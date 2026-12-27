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
            ->lockForUpdate()->first();
        if (!$line) {
            throw new RuntimeException('Không tìm thấy dòng đã duyệt trong doanh nghiệp.');
        }
        return $line;
    }

    public function requestCorrection(string $company, int $entryId, int $entryVersion,
        int $requester, int $delta, string $reason, string $requestId): array
    {
        if (!$delta || trim($reason) === '' || !Str::isUuid($requestId)) {
            throw new RuntimeException('Thiếu lý do, chênh lệch hoặc UUID hợp lệ.');
        }
        return DB::transaction(function () use ($company, $entryId, $entryVersion, $requester, $delta, $reason, $requestId) {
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
            $other = DB::table('tsh_submission_lines as l')->join('tsh_entries as e', 'e.id', '=', 'l.entry_id')
                ->where('e.user_id', $requester)->where('e.work_date', $entry->work_date)
                ->where('l.company_ref', $company)->where('l.entry_id', '<>', $entryId)
                ->whereIn('l.status', ['approved', 'locked'])->sum('l.minutes');
            if ($new < 0 || $new + $other > 720) {
                throw new RuntimeException('Thời lượng sau điều chỉnh ngoài giới hạn.');
            }
            $billing = DB::table('tsh_billing_lines as l')->join('tsh_billing_batches as b', 'b.id', '=', 'l.batch_id')
                ->where('l.submission_line_id', $line->id)->select('b.status', 'b.invoice_ref')->get();
            if ($billing->contains(fn ($b) => $b->status !== 'confirmed')) {
                throw new RuntimeException('Đợt tính phí đang chờ đối soát (409).');
            }
            $invoice = $billing->first()?->invoice_ref;
            if ($billing->isNotEmpty() && !$invoice) {
                throw new RuntimeException('Thiếu mã hóa đơn đã xác nhận.');
            }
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
            $c = DB::table('tsh_corrections')->lockForUpdate()->find($id);
            if (!$c || $c->status !== 'pending' || $c->version != $version) {
                throw new RuntimeException('Phiếu hoặc phiên bản không còn hợp lệ (409).');
            }
            $line = $this->line($company, $c->entry_id);
            $this->permission($reviewer, 'approve', $company, $line->project_ref);
            if ($c->requested_by == $reviewer) {
                throw new RuntimeException('Không tự duyệt (403).');
            }
            $entry = DB::table('tsh_entries')->find($c->entry_id);
            if (!$entry || $entry->version != $c->entry_version) {
                throw new RuntimeException('Dòng gốc đã đổi phiên bản (409).');
            }
            DB::table('tsh_corrections')->where('id', $id)->update([
                'status' => $c->invoice_ref ? 'reconciling' : 'applied', 'reviewer_id' => $reviewer,
                'decided_at' => now(), 'version' => $version + 1, 'updated_at' => now(),
            ]);
            return (array) DB::table('tsh_corrections')->find($id);
        }, 3);
    }

    public function handoffBillableHours(string $requestId, string $company, string $project,
        int $period, int $actor, array $entryIds, array $contract): array
    {
        if (!Str::isUuid($requestId) || empty($contract['ref']) || empty($contract['version'])
            || empty($contract['currency']) || !isset($contract['rate']) || !is_numeric($contract['rate'])
            || $contract['rate'] < 0) {
            throw new RuntimeException('Thiếu hợp đồng, phiên bản, đơn giá hoặc UUID.');
        }
        $this->permission($actor, 'export', $company, $project);
        $entryIds = array_values(array_unique(array_map('intval', $entryIds)));
        sort($entryIds);
        return DB::transaction(function () use ($requestId, $company, $project, $period, $actor, $entryIds, $contract) {
            $periodRow = DB::table('tsh_periods')->where('company_ref', $company)->lockForUpdate()->find($period);
            if (!$periodRow) {
                throw new RuntimeException('Kỳ không thuộc doanh nghiệp.');
            }
            $entryIds = DB::table('tsh_submission_lines as l')->join('tsh_submissions as s', 's.id', '=', 'l.submission_id')
                ->where('l.company_ref', $company)->where('l.project_ref', $project)->where('s.period_id', $period)
                ->whereIn('l.entry_id', $entryIds)->whereIn('l.status', ['approved', 'locked'])
                ->where('l.billable', true)->pluck('l.entry_id')->map(fn ($id) => (int) $id)->unique()->sort()->values()->all();
            $batch = DB::table('tsh_billing_batches')->where('company_ref', $company)->where('request_id', $requestId)->first();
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

    public function confirmBatch(string $company, string $project, int $batchId, int $actor, string $invoice): void
    {
        $this->permission($actor, 'reconcile', $company, $project);
        if (trim($invoice) === '') {
            throw new RuntimeException('Thiếu mã hóa đơn xác nhận.');
        }
        DB::transaction(function () use ($company, $project, $batchId, $invoice) {
            $batch = DB::table('tsh_billing_batches')->where('company_ref', $company)->lockForUpdate()->find($batchId);
            $lines = DB::table('tsh_billing_lines as b')->join('tsh_submission_lines as l', 'l.id', '=', 'b.submission_line_id')
                ->where('b.batch_id', $batchId)->get(['l.project_ref', 'l.company_ref']);
            if (!$batch || $lines->isEmpty() || $lines->contains(fn ($l) => $l->project_ref !== $project || $l->company_ref !== $company)) {
                throw new RuntimeException('Đợt không thuộc phạm vi.');
            }
            if ($batch->status === 'confirmed' && $batch->invoice_ref === $invoice) {
                return;
            }
            if ($batch->status !== 'pending_confirmation') {
                throw new RuntimeException('Đợt không còn chờ xác nhận (409).');
            }
            DB::table('tsh_billing_lines')->where('batch_id', $batchId)->update(['status' => 'confirmed', 'updated_at' => now()]);
            DB::table('tsh_billing_batches')->where('id', $batchId)->update([
                'status' => 'confirmed', 'invoice_ref' => $invoice, 'confirmed_at' => now(),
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
        $internal = $billable = $confirmed = 0;
        foreach ($lines as $line) {
            $minutes = $line->minutes + DB::table('tsh_corrections')->where('entry_id', $line->entry_id)
                ->where('status', 'applied')->sum('delta_minutes');
            $line->billable ? $billable += $minutes : $internal += $minutes;
            $confirmed += DB::table('tsh_billing_lines')->where('submission_line_id', $line->id)
                ->where('status', 'confirmed')->sum('minutes');
        }
        return ['approved_minutes' => $internal + $billable, 'internal_approved_minutes' => $internal,
            'billable_approved_minutes' => $billable, 'transferred_minutes' => $confirmed,
            'remaining_billable_minutes' => max(0, $billable - $confirmed),
            'reconciliation_gap_minutes' => max(0, $confirmed - $billable)];
    }
}
