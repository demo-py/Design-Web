<?php

namespace Modules\Timesheets\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

final class BillingReconciliationService
{
    private function permission(int $actor, string $action, string $company, string $project): void
    {
        foreach ([$company, $project] as $ref) {
            if (!preg_match('/\A[A-Za-z0-9_.-]+\z/', $ref)) {
                throw new RuntimeException('Phạm vi không hợp lệ (403).');
            }
        }
        $name = "$action Timesheets $company/$project";
        if (!\App\Models\User::findOrFail($actor)->getAllPermissions()->contains(
            fn ($p) => $p->guard_name === 'web' && $p->name === $name
        )) {
            throw new RuntimeException('Không có quyền trong dự án (403).');
        }
    }

    private function line(string $company, int $entry): object
    {
        $line = DB::table('tsh_submission_lines')->where('company_ref', $company)
            ->where('entry_id', $entry)->whereIn('status', ['approved', 'locked'])
            ->orderByDesc('entry_version')->lockForUpdate()->first();
        if (!$line) {
            throw new RuntimeException('Không tìm thấy dòng đã duyệt trong doanh nghiệp.');
        }
        return $line;
    }

    private function correctionReviewer(string $company, object $line, int $reviewer, ?SourceProjection $projection): void
    {
        $this->permission($reviewer, 'approve', $company, $line->project_ref);
        if ($projection !== null) {
            $day = DB::table('tsh_entries')->where('id', $line->entry_id)->value('work_date');
            if (!$day || !$projection->canApprove($company, $reviewer, $line->project_ref, $day)) {
                throw new RuntimeException('Quyền quản lý nguồn đã hết hiệu lực (403).');
            }
        }
    }

    private function invoiceForLine(int $lineId): ?string
    {
        $billing = DB::table('tsh_billing_lines as l')->join('tsh_billing_batches as b', 'b.id', '=', 'l.batch_id')
            ->where('l.submission_line_id', $lineId)->select('b.status', 'b.invoice_ref')->get();
        if ($billing->contains(fn ($b) => $b->status !== 'confirmed')) {
            throw new RuntimeException('Đợt tính phí đang chờ đối soát (409).');
        }
        $invoices = $billing->pluck('invoice_ref')->unique()->values();
        if ($invoices->count() > 1 || ($billing->isNotEmpty() && !$invoices->first())) {
            throw new RuntimeException('Thiếu hoặc có nhiều hóa đơn, cần đối soát trước khi điều chỉnh (409).');
        }
        return $invoices->first();
    }

    private function validateDailyMinutes(string $company, object $entry, int $lineId, int $newMinutes): void
    {
        $others = DB::table('tsh_submission_lines as l')->join('tsh_entries as e', 'e.id', '=', 'l.entry_id')
            ->where('e.user_id', $entry->user_id)->where('e.work_date', $entry->work_date)
            ->where('l.company_ref', $company)->where('l.id', '<>', $lineId)
            ->whereIn('l.status', ['approved', 'locked'])->get(['l.id', 'l.entry_id', 'l.minutes']);
        $total = $newMinutes;
        foreach ($others as $other) {
            $total += $other->minutes + DB::table('tsh_corrections')->where('entry_id', $other->entry_id)
                ->where('status', 'applied')->sum('delta_minutes');
        }
        if ($newMinutes <= 0 || $total > 720) {
            throw new RuntimeException('Thời lượng sau điều chỉnh phải lớn hơn 0 và trong giới hạn.');
        }
    }

    public function requestCorrection(string $company, int $entryId, int $entryVersion,
        int $requester, int $delta, string $reason, string $requestId): array
    {
        if (!$delta || trim($reason) === '' || mb_strlen($reason) > 500 || !Str::isUuid($requestId)) {
            throw new RuntimeException('Thiếu lý do, chênh lệch hoặc UUID hợp lệ.');
        }
        return DB::transaction(function () use ($company, $entryId, $entryVersion, $requester, $delta, $reason, $requestId) {
            DB::table('users')->where('id', $requester)->lockForUpdate()->firstOrFail();
            $line = $this->line($company, $entryId);
            $entry = DB::table('tsh_entries')->find($entryId);
            if (!$entry || (int) $entry->user_id !== $requester || $entry->version != $entryVersion) {
                throw new RuntimeException('Sai chủ sở hữu hoặc phiên bản (403/409).');
            }
            $existing = DB::table('tsh_corrections')->where('requested_by', $requester)->where('request_id', $requestId)->first();
            if ($existing) {
                if ($existing->entry_id != $entryId || $existing->entry_version != $entryVersion
                    || $existing->delta_minutes != $delta || $existing->reason !== $reason) {
                    throw new RuntimeException('Nội dung khác với request_id (409).');
                }
                return (array) $existing;
            }
            if (DB::table('tsh_corrections')->where('entry_id', $entryId)
                ->whereIn('status', ['pending', 'reconciling'])->exists()) {
                throw new RuntimeException('Đã có phiếu đang xử lý (409).');
            }
            $effective = $line->minutes + DB::table('tsh_corrections')->where('entry_id', $entryId)
                ->where('status', 'applied')->sum('delta_minutes');
            $new = $effective + $delta;
            $this->validateDailyMinutes($company, $entry, $line->id, $new);
            $invoice = $this->invoiceForLine($line->id);
            $id = DB::table('tsh_corrections')->insertGetId([
                'entry_id' => $entryId, 'entry_version' => $entryVersion, 'requested_by' => $requester,
                'request_id' => $requestId, 'original_minutes' => $effective, 'delta_minutes' => $delta,
                'reason' => $reason, 'invoice_ref' => $invoice, 'status' => 'pending',
                'created_at' => now(), 'updated_at' => now(),
            ]);
            return (array) DB::table('tsh_corrections')->find($id);
        }, 3);
    }

    public function approveCorrection(string $company, int $id, int $reviewer, int $version): array
    {
        return DB::transaction(function () use ($company, $id, $reviewer, $version) {
            $projection = app(SourceBridge::class)->projection($company, true);
            $owner = DB::table('tsh_corrections')->where('id', $id)->value('requested_by');
            if (!$owner) {
                throw new RuntimeException('Không tìm thấy phiếu (409).');
            }
            DB::table('users')->where('id', $owner)->lockForUpdate()->firstOrFail();
            $c = DB::table('tsh_corrections')->lockForUpdate()->find($id);
            if (!$c || $c->status !== 'pending' || $c->version != $version) {
                throw new RuntimeException('Phiếu hoặc phiên bản không còn hợp lệ (409).');
            }
            $line = $this->line($company, $c->entry_id);
            $this->correctionReviewer($company, $line, $reviewer, $projection);
            if ($c->requested_by == $reviewer) {
                throw new RuntimeException('Không tự duyệt (403).');
            }
            $entry = DB::table('tsh_entries')->find($c->entry_id);
            if (!$entry || $entry->version != $c->entry_version) {
                throw new RuntimeException('Dòng gốc đã đổi phiên bản (409).');
            }
            if ($this->invoiceForLine($line->id) !== $c->invoice_ref) {
                throw new RuntimeException('Trạng thái hóa đơn đã thay đổi, cần đối soát (409).');
            }
            $this->validateDailyMinutes($company, $entry, $line->id, $c->original_minutes + $c->delta_minutes);
            DB::table('tsh_corrections')->where('id', $id)->update([
                'status' => $c->invoice_ref ? 'reconciling' : 'applied', 'reviewer_id' => $reviewer,
                'decided_at' => now(), 'version' => $version + 1, 'updated_at' => now(),
            ]);
            return (array) DB::table('tsh_corrections')->find($id);
        }, 3);
    }

    public function rejectCorrection(string $company, int $id, int $reviewer, int $version, string $reason): array
    {
        if (trim($reason) === '' || mb_strlen($reason) > 500) {
            throw new RuntimeException('Cần lý do từ chối tối đa 500 ký tự.');
        }
        return DB::transaction(function () use ($company, $id, $reviewer, $version, $reason) {
            $projection = app(SourceBridge::class)->projection($company, true);
            $c = DB::table('tsh_corrections')->lockForUpdate()->find($id);
            if (!$c || $c->status !== 'pending' || $c->version != $version) {
                throw new RuntimeException('Phiếu hoặc phiên bản không còn hợp lệ (409).');
            }
            $line = $this->line($company, $c->entry_id);
            $this->correctionReviewer($company, $line, $reviewer, $projection);
            if ($c->requested_by == $reviewer) {
                throw new RuntimeException('Không tự duyệt (403).');
            }
            DB::table('tsh_corrections')->where('id', $id)->update([
                'status' => 'rejected', 'reviewer_id' => $reviewer, 'decision_reason' => $reason,
                'decided_at' => now(), 'version' => $version + 1, 'updated_at' => now(),
            ]);
            return (array) DB::table('tsh_corrections')->find($id);
        }, 3);
    }

    public function handoffBillableHours(string $requestId, string $company, string $project,
        int $period, int $actor, array $entryIds, array $contract): array
    {
        if (!Str::isUuid($requestId) || !is_string($contract['ref'] ?? null) || trim($contract['ref']) === ''
            || strlen($contract['ref']) > 64 || !is_string($contract['version'] ?? null) || trim($contract['version']) === ''
            || strlen($contract['version']) > 64 || !is_string($contract['currency'] ?? null)
            || !preg_match('/\A[A-Z]{3}\z/', $contract['currency'])
            || !is_scalar($contract['rate'] ?? null)
            || !preg_match('/\A\d{1,14}(?:\.\d{1,4})?\z/', (string) ($contract['rate'] ?? ''))) {
            throw new RuntimeException('Thiếu hợp đồng, phiên bản, đơn giá hoặc UUID.');
        }
        $this->permission($actor, 'export', $company, $project);
        foreach ($entryIds as $id) {
            if (!is_int($id) || $id < 1) {
                throw new RuntimeException('Mã dòng giờ không hợp lệ.');
            }
        }
        $entryIds = array_values(array_unique(array_map('intval', $entryIds)));
        sort($entryIds);
        $rate = (string) $contract['rate'];
        [$whole, $fraction] = array_pad(explode('.', $rate, 2), 2, '');
        $rate = (ltrim($whole, '0') ?: '0').'.'.str_pad($fraction, 4, '0');
        $fingerprint = hash('sha256', json_encode([$company, $project, $period, $actor, $entryIds,
            $contract['ref'], $contract['version'], $contract['currency'], $rate], JSON_THROW_ON_ERROR));
        return DB::transaction(function () use ($requestId, $company, $project, $period, $actor, $entryIds, $contract, $fingerprint) {
            $periodRow = DB::table('tsh_periods')->where('company_ref', $company)->lockForUpdate()->find($period);
            if (!$periodRow) {
                throw new RuntimeException('Kỳ không thuộc doanh nghiệp.');
            }
            $batch = DB::table('tsh_billing_batches')->where('company_ref', $company)->where('request_id', $requestId)->first();
            if ($batch && $batch->request_fingerprint !== null) {
                if (!hash_equals($batch->request_fingerprint, $fingerprint)) {
                    throw new RuntimeException('request_id đã dùng cho nội dung khác (409).');
                }
                return ['batch_id' => $batch->id, 'status' => $batch->status, 'idempotent_hit' => true];
            }
            $scoped = DB::table('tsh_submission_lines as l')->join('tsh_submissions as s', 's.id', '=', 'l.submission_id')
                ->where('l.company_ref', $company)->where('l.project_ref', $project)->where('s.period_id', $period)
                ->whereIn('l.entry_id', $entryIds)->whereIn('l.status', ['approved', 'locked'])
                ->select('l.entry_id', 'l.billable')->get();
            $scopedIds = $scoped->pluck('entry_id')->map(fn ($id) => (int) $id)->unique()->sort()->values()->all();
            if (!$entryIds || $scopedIds !== $entryIds) {
                throw new RuntimeException('Dòng giờ không thuộc kỳ, dự án hoặc chưa được duyệt (403).');
            }
            $entryIds = $scoped->filter(fn ($line) => (bool) $line->billable)
                ->pluck('entry_id')->map(fn ($id) => (int) $id)->unique()->sort()->values()->all();
            if ($batch) {
                $parts = DB::table('tsh_billing_lines as b')->join('tsh_submission_lines as l', 'l.id', '=', 'b.submission_line_id')
                    ->where('b.batch_id', $batch->id)->get(['l.entry_id', 'l.project_ref', 'b.rate_version', 'b.hourly_rate']);
                $ids = $parts->pluck('entry_id')->map(fn ($id) => (int) $id)->unique()->sort()->values()->all();
                if ($batch->period_id != $period || $batch->created_by != $actor || $batch->contract_ref !== $contract['ref']
                    || $batch->currency !== $contract['currency'] || $ids !== $entryIds
                    || $parts->contains(fn ($p) => $p->project_ref !== $project || $p->rate_version !== $contract['version']
                        || (float) $p->hourly_rate !== (float) $contract['rate'])) {
                    throw new RuntimeException('request_id đã dùng cho nội dung khác (409).');
                }
                return ['batch_id' => $batch->id, 'status' => $batch->status, 'idempotent_hit' => true];
            }
            $lines = DB::table('tsh_submission_lines as l')->join('tsh_submissions as s', 's.id', '=', 'l.submission_id')
                ->where('l.company_ref', $company)->where('l.project_ref', $project)->where('s.period_id', $period)
                ->whereIn('l.entry_id', $entryIds)->whereIn('l.status', ['approved', 'locked'])
                ->where('l.billable', true)->select('l.*')->lockForUpdate()->get();
            $parts = [];
            foreach ($lines as $line) {
                if (DB::table('tsh_corrections')->where('entry_id', $line->entry_id)
                    ->whereIn('status', ['pending', 'reconciling'])->exists()) {
                    throw new RuntimeException('Dòng giờ có phiếu điều chỉnh đang xử lý (409).');
                }
                $delta = DB::table('tsh_corrections')->where('entry_id', $line->entry_id)->where('status', 'applied')->sum('delta_minutes');
                $minutes = $line->minutes + $delta;
                $reserved = DB::table('tsh_billing_lines')->where('submission_line_id', $line->id)
                    ->whereIn('status', ['reserved', 'confirmed'])->sum('minutes');
                if ($minutes < $reserved) {
                    throw new RuntimeException('Giờ đã bàn giao vượt giờ hiệu lực, cần đối soát.');
                }
                if ($minutes > $reserved) {
                    $parts[] = [$line->id, $reserved, $minutes - $reserved];
                }
            }
            if (!$parts) {
                throw new RuntimeException('Không có giờ tính phí đủ điều kiện.');
            }
            $batchId = DB::table('tsh_billing_batches')->insertGetId([
                'company_ref' => $company, 'period_id' => $period, 'created_by' => $actor,
                'request_id' => $requestId, 'contract_ref' => $contract['ref'], 'currency' => $contract['currency'],
                'request_fingerprint' => $fingerprint,
                'status' => 'pending_confirmation', 'created_at' => now(), 'updated_at' => now(),
            ]);
            $total = 0;
            foreach ($parts as [$lineId, $offset, $minutes]) {
                DB::table('tsh_billing_lines')->insert([
                    'batch_id' => $batchId, 'submission_line_id' => $lineId, 'allocation_id' => (string) Str::uuid(),
                    'offset_minutes' => $offset, 'minutes' => $minutes, 'rate_version' => $contract['version'],
                    'hourly_rate' => $contract['rate'], 'status' => 'reserved', 'created_at' => now(), 'updated_at' => now(),
                ]);
                $total += $minutes;
            }
            return ['batch_id' => $batchId, 'status' => 'pending_confirmation', 'total_minutes' => $total, 'idempotent_hit' => false];
        }, 3);
    }

    public function invoicingPayload(string $company, string $project, int $batchId, int $actor): array
    {
        // The sender must also be allowed to record a verified confirmation.
        $this->permission($actor, 'export', $company, $project);
        $this->permission($actor, 'reconcile', $company, $project);
        $batch = DB::table('tsh_billing_batches')->where('company_ref', $company)->find($batchId);
        $lines = DB::table('tsh_billing_lines as b')->join('tsh_submission_lines as l', 'l.id', '=', 'b.submission_line_id')
            ->where('b.batch_id', $batchId)->orderBy('b.id')
            ->get(['b.allocation_id', 'b.offset_minutes', 'b.minutes', 'b.hourly_rate', 'b.rate_version',
                'b.status', 'l.id as submission_line_id', 'l.entry_id', 'l.entry_version',
                'l.company_ref', 'l.project_ref', 'l.billable']);
        if (!$batch || $lines->isEmpty() || $lines->contains(fn ($l) => $l->company_ref !== $company
            || $l->project_ref !== $project || !$l->billable)) {
            throw new RuntimeException('Đợt không thuộc phạm vi.');
        }
        if (!in_array($batch->status, ['pending_confirmation', 'confirmed'], true)) {
            throw new RuntimeException('Đợt chưa sẵn sàng bàn giao (409).');
        }
        return [
            'request_id' => $batch->request_id, 'company_ref' => $company, 'project_ref' => $project,
            'period_id' => (int) $batch->period_id, 'contract_ref' => $batch->contract_ref,
            'currency' => $batch->currency, 'status' => $batch->status, 'invoice_ref' => $batch->invoice_ref,
            'lines' => $lines->map(fn ($l) => [
                'allocation_id' => $l->allocation_id, 'offset_minutes' => (int) $l->offset_minutes,
                'submission_line_id' => (int) $l->submission_line_id, 'entry_id' => (int) $l->entry_id,
                'entry_version' => (int) $l->entry_version,
                'minutes' => (int) $l->minutes, 'hourly_rate' => (string) $l->hourly_rate,
                'rate_version' => $l->rate_version,
            ])->all(),
        ];
    }

    public function confirmBatch(string $company, string $project, int $batchId, int $actor, array $ack): void
    {
        $this->permission($actor, 'reconcile', $company, $project);
        DB::transaction(function () use ($company, $project, $batchId, $ack) {
            $batch = DB::table('tsh_billing_batches')->where('company_ref', $company)->lockForUpdate()->find($batchId);
            $lines = DB::table('tsh_billing_lines as b')->join('tsh_submission_lines as l', 'l.id', '=', 'b.submission_line_id')
                ->where('b.batch_id', $batchId)->get(['b.id', 'b.allocation_id', 'b.minutes', 'b.rate_version',
                    'b.status', 'b.invoice_line_ref', 'l.entry_version', 'l.project_ref', 'l.company_ref']);
            if (!$batch || $lines->isEmpty() || $lines->contains(fn ($l) => $l->project_ref !== $project || $l->company_ref !== $company)) {
                throw new RuntimeException('Đợt không thuộc phạm vi.');
            }
            $invoice = $ack['invoice_ref'] ?? null;
            $version = $ack['invoice_version'] ?? null;
            $received = $ack['lines'] ?? null;
            $invalid = fn () => throw new InvoicingException('Phản hồi hóa đơn thiếu hoặc không khớp từng dòng. Đợt cần đối soát.', 502);
            if (($ack['status'] ?? null) !== 'confirmed' || ($ack['request_id'] ?? null) !== $batch->request_id
                || ($ack['company_ref'] ?? null) !== $company || ($ack['project_ref'] ?? null) !== $project
                || !is_string($invoice) || trim($invoice) === '' || mb_strlen($invoice) > 100
                || !is_int($version) || $version < 1 || !is_array($received) || !array_is_list($received)
                || count($received) !== $lines->count()) {
                $invalid();
            }
            $byId = [];
            $refs = [];
            foreach ($received as $item) {
                if (!is_array($item) || !is_string($item['allocation_id'] ?? null)
                    || !is_string($item['invoice_line_ref'] ?? null) || trim($item['invoice_line_ref']) === ''
                    || mb_strlen($item['invoice_line_ref']) > 100 || isset($byId[$item['allocation_id']])
                    || isset($refs[$item['invoice_line_ref']])) {
                    $invalid();
                }
                $byId[$item['allocation_id']] = $item;
                $refs[$item['invoice_line_ref']] = true;
            }
            foreach ($lines as $line) {
                $item = $byId[$line->allocation_id] ?? null;
                if (!$item || ($item['minutes'] ?? null) !== (int) $line->minutes
                    || ($item['entry_version'] ?? null) !== (int) $line->entry_version
                    || ($item['rate_version'] ?? null) !== $line->rate_version) {
                    $invalid();
                }
            }
            if ($batch->status === 'confirmed' && $batch->invoice_ref === $invoice
                && (int) $batch->invoice_version === $version
                && $lines->every(fn ($line) => $line->invoice_line_ref === $byId[$line->allocation_id]['invoice_line_ref'])) {
                return;
            }
            if ($batch->status !== 'pending_confirmation' || $lines->contains(fn ($line) => $line->status !== 'reserved')) {
                throw new RuntimeException('Đợt không còn chờ xác nhận (409).');
            }
            foreach ($lines as $line) {
                DB::table('tsh_billing_lines')->where('id', $line->id)->update([
                    'status' => 'confirmed', 'invoice_line_ref' => $byId[$line->allocation_id]['invoice_line_ref'],
                    'updated_at' => now(),
                ]);
            }
            DB::table('tsh_billing_batches')->where('id', $batchId)->update([
                'status' => 'confirmed', 'invoice_ref' => $invoice, 'invoice_version' => $version, 'confirmed_at' => now(),
                'version' => $batch->version + 1, 'updated_at' => now(),
            ]);
        }, 3);
    }

    public function buildPeriodReportSummary(string $company, string $project, int $period, int $actor): array
    {
        $this->permission($actor, 'report', $company, $project);
        $lines = DB::table('tsh_submission_lines as l')->join('tsh_submissions as s', 's.id', '=', 'l.submission_id')
            ->where('l.company_ref', $company)->where('l.project_ref', $project)->where('s.period_id', $period)
            ->whereIn('l.status', ['approved', 'locked'])->select('l.*')->get();
        $internal = $billable = $confirmed = $reserved = $gap = $available = 0;
        $original = $applied = $pendingCorrection = 0;
        foreach ($lines as $line) {
            $delta = (int) DB::table('tsh_corrections')->where('entry_id', $line->entry_id)
                ->where('status', 'applied')->sum('delta_minutes');
            $pendingDelta = (int) DB::table('tsh_corrections')->where('entry_id', $line->entry_id)
                ->whereIn('status', ['pending', 'reconciling'])->sum('delta_minutes');
            $original += (int) $line->minutes;
            $applied += $delta;
            $pendingCorrection += $pendingDelta;
            $minutes = $line->minutes + $delta;
            $line->billable ? $billable += $minutes : $internal += $minutes;
            $transferred = (int) DB::table('tsh_billing_lines')->where('submission_line_id', $line->id)
                ->where('status', 'confirmed')->sum('minutes');
            $pending = (int) DB::table('tsh_billing_lines')->where('submission_line_id', $line->id)
                ->where('status', 'reserved')->sum('minutes');
            $confirmed += $transferred;
            $reserved += $pending;
            if ($line->billable) {
                // Do not offset an overbilled line against another line with unused hours.
                $gap += max(0, $transferred + $pending - $minutes);
                $available += max(0, $minutes - $transferred - $pending);
            }
        }
        return ['approved_minutes' => $internal + $billable, 'internal_approved_minutes' => $internal,
            'original_minutes' => $original, 'applied_correction_minutes' => $applied,
            'pending_correction_minutes' => $pendingCorrection, 'effective_minutes' => $internal + $billable,
            'billable_approved_minutes' => $billable, 'transferred_minutes' => $confirmed,
            'remaining_billable_minutes' => max(0, $billable - $confirmed),
            'reserved_minutes' => $reserved,
            'available_billable_minutes' => $available,
            'reconciliation_gap_minutes' => $gap];
    }
}
