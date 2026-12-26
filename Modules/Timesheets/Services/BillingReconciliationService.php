<?php

namespace Modules\Timesheets\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

class BillingReconciliationService
{
    /**
     * TSH-MF-04: Tạo phiếu điều chỉnh giờ đã duyệt hoặc khóa (T011 / T013)
     */
    public function requestCorrection(
        int $companyId,
        int $entryId,
        int $entryVersion,
        int $requesterId,
        int $deltaMinutes,
        string $reason,
        string $requestId
    ): array {
        if ($deltaMinutes === 0) {
            throw new RuntimeException('Mức điều chỉnh (delta_minutes) phải khác 0.');
        }

        if (trim($reason) === '') {
            throw new RuntimeException('Bắt buộc nhập lý do điều chỉnh.');
        }

        return DB::transaction(function () use (
            $companyId, $entryId, $entryVersion, $requesterId, $deltaMinutes, $reason, $requestId
        ) {
            // 1. Kiểm tra Idempotency theo request_id của người gửi
            $existing = DB::table('tsh_corrections')
                ->where('requested_by', $requesterId)
                ->where('request_id', $requestId)
                ->first();

            if ($existing) {
                if ((int) $existing->entry_id === $entryId && (int) $existing->delta_minutes === $deltaMinutes) {
                    return (array) $existing;
                }
                throw new RuntimeException('Mã request_id đã được sử dụng cho nội dung khác (409).');
            }

            // 2. Khóa và kiểm tra dòng giờ gốc đã duyệt/khóa
            $line = DB::table('tsh_submission_lines')
                ->where('company_id', $companyId)
                ->where('entry_id', $entryId)
                ->lockForUpdate()
                ->first();

            if (!$line || !in_array($line->status, ['approved', 'locked'], true)) {
                throw new RuntimeException('Dòng giờ không tồn tại hoặc chưa ở trạng thái duyệt/khóa.');
            }

            if ((int) $line->version !== $entryVersion) {
                throw new RuntimeException('Phiên bản hồ sơ đã thay đổi, vui lòng tải lại (409).');
            }

            // Chặn hai phiếu pending cùng mở trên một phiên bản
            $hasOpenCorrection = DB::table('tsh_corrections')
                ->where('entry_id', $entryId)
                ->where('entry_version', $entryVersion)
                ->whereIn('status', ['pending', 'reconciling'])
                ->exists();

            if ($hasOpenCorrection) {
                throw new RuntimeException('Đang có phiếu điều chỉnh chờ xử lý trên phiên bản này.');
            }

            $newMinutes = (int) $line->approved_minutes + $deltaMinutes;
            if ($newMinutes < 0) {
                throw new RuntimeException('Số phút sau điều chỉnh không được nhỏ hơn 0.');
            }

            // Kiểm tra tổng giờ trong ngày không vượt quá 720 phút (12 giờ)
            $dailyTotal = (int) DB::table('tsh_submission_lines')
                ->where('user_id', $line->user_id)
                ->where('work_date', $line->work_date)
                ->where('entry_id', '!=', $entryId)
                ->whereIn('status', ['approved', 'locked'])
                ->sum('approved_minutes');

            if (($dailyTotal + $newMinutes) > 720) {
                throw new RuntimeException('Tổng thời lượng trong ngày vượt quá giới hạn 720 phút.');
            }

            // Lấy mã hóa đơn cũ nếu dòng giờ đã được bàn giao
            $billed = DB::table('tsh_billing_lines')
                ->where('entry_id', $entryId)
                ->where('status', 'confirmed')
                ->first();

            $id = DB::table('tsh_corrections')->insertGetId([
                'company_id'       => $companyId,
                'entry_id'         => $entryId,
                'entry_version'    => $entryVersion,
                'requested_by'     => $requesterId,
                'request_id'       => $requestId,
                'original_minutes' => $line->approved_minutes,
                'delta_minutes'    => $deltaMinutes,
                'new_minutes'      => $newMinutes,
                'reason'           => $reason,
                'invoice_ref'      => $billed->invoice_ref ?? null,
                'status'           => 'pending',
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);

            return (array) DB::table('tsh_corrections')->where('id', $id)->first();
        });
    }

    /**
     * TSH-MF-04: Duyệt phiếu điều chỉnh (Chuyển applied hoặc reconciling nếu đã xuất hóa đơn)
     */
    public function approveCorrection(int $correctionId, int $approverId, int $expectedVersion): array
    {
        return DB::transaction(function () use ($correctionId, $approverId, $expectedVersion) {
            $correction = DB::table('tsh_corrections')->where('id', $correctionId)->lockForUpdate()->first();

            if (!$correction || $correction->status !== 'pending') {
                throw new RuntimeException('Phiếu điều chỉnh không hợp lệ hoặc đã được xử lý.');
            }

            if ((int) $correction->requested_by === $approverId) {
                throw new RuntimeException('Người duyệt phải khác người gửi phiếu (403).');
            }

            $line = DB::table('tsh_submission_lines')
                ->where('entry_id', $correction->entry_id)
                ->lockForUpdate()
                ->first();

            if ((int) $line->version !== $expectedVersion) {
                throw new RuntimeException('Dữ liệu gốc đã thay đổi phiên bản (409).');
            }

            // Nếu đã có hóa đơn phát hành -> chuyển reconciling chờ Invoicing xác nhận chứng từ bù
            $nextStatus = !empty($correction->invoice_ref) ? 'reconciling' : 'applied';

            DB::table('tsh_corrections')->where('id', $correctionId)->update([
                'status'      => $nextStatus,
                'approved_by' => $approverId,
                'approved_at' => now(),
                'updated_at'  => now(),
            ]);

            // Tăng version hồ sơ để chặn xung đột đồng thời, giữ nguyên approved_minutes gốc
            DB::table('tsh_submission_lines')->where('entry_id', $correction->entry_id)->update([
                'version'    => $expectedVersion + 1,
                'updated_at' => now(),
            ]);

            return (array) DB::table('tsh_corrections')->where('id', $correctionId)->first();
        });
    }

    /**
     * TSH-MF-05: Bàn giao giờ tính phí sang Invoicing (Chống trùng qua request_id)
     */
    public function handoffBillableHours(
        string $requestId,
        string $allocationId,
        int $companyId,
        int $projectId,
        int $periodId,
        array $entryIds,
        array $contractRates // ['project_id' => ['rate' => 100000, 'version' => 'v1']]
    ): array {
        return DB::transaction(function () use (
            $requestId, $allocationId, $companyId, $projectId, $periodId, $entryIds, $contractRates
        ) {
            // 1. Idempotency: Gửi lại cùng request_id không tạo thêm giờ bàn giao
            $existingLines = DB::table('tsh_billing_lines')->where('request_id', $requestId)->get();
            if ($existingLines->isNotEmpty()) {
                return [
                    'allocation_id'  => $existingLines->first()->allocation_id,
                    'status'         => $existingLines->first()->status,
                    'total_minutes'  => (int) $existingLines->sum('billable_minutes'),
                    'idempotent_hit' => true,
                ];
            }

            if (!isset($contractRates[$projectId]['rate'])) {
                throw new RuntimeException('Thiếu đơn giá hợp đồng cho dự án, giữ chờ bàn giao.');
            }

            $unitRate    = (float) $contractRates[$projectId]['rate'];
            $rateVersion = (string) ($contractRates[$projectId]['version'] ?? 'v1');

            // 2. Lọc dòng đã duyệt, có tính phí (loại bỏ giờ nội bộ) và chưa từng bàn giao
            $eligibleLines = DB::table('tsh_submission_lines as sl')
                ->leftJoin('tsh_billing_lines as bl', function ($join) {
                    $join->on('sl.entry_id', '=', 'bl.entry_id')
                         ->whereIn('bl.status', ['pending_confirmation', 'confirmed']);
                })
                ->where('sl.company_id', $companyId)
                ->where('sl.project_id', $projectId)
                ->where('sl.period_id', $periodId)
                ->whereIn('sl.entry_id', $entryIds)
                ->whereIn('sl.status', ['approved', 'locked'])
                ->where('sl.is_billable', true)
                ->whereNull('bl.id')
                ->select('sl.*')
                ->lockForUpdate()
                ->get();

            if ($eligibleLines->isEmpty()) {
                throw new RuntimeException('Không có dòng giờ tính phí hợp lệ hoặc các dòng đã được giữ chỗ.');
            }

            $totalTransferred = 0;

            foreach ($eligibleLines as $line) {
                // Cộng gộp delta_minutes từ các phiếu điều chỉnh đã applied đúng 1 lần
                $appliedDelta = (int) DB::table('tsh_corrections')
                    ->where('entry_id', $line->entry_id)
                    ->where('status', 'applied')
                    ->sum('delta_minutes');

                $effectiveMinutes = max(0, (int) $line->approved_minutes + $appliedDelta);
                if ($effectiveMinutes === 0) {
                    continue;
                }

                // Chỉ dùng mô tả khách hàng đã được duyệt từ luồng AI-02, không dùng ghi chú nội bộ
                $externalComment = !empty($line->ai_comment_approved_by) ? $line->approved_external_comment : null;
                $amount = round(($effectiveMinutes / 60) * $unitRate, 2);

                DB::table('tsh_billing_lines')->insert([
                    'company_id'                => $companyId,
                    'project_id'                => $projectId,
                    'period_id'                 => $periodId,
                    'allocation_id'             => $allocationId,
                    'request_id'                => $requestId,
                    'entry_id'                  => $line->entry_id,
                    'entry_version'             => $line->version,
                    'billable_minutes'          => $effectiveMinutes,
                    'unit_rate'                 => $unitRate,
                    'rate_version'              => $rateVersion,
                    'amount'                    => $amount,
                    'approved_external_comment' => $externalComment,
                    'status'                    => 'pending_confirmation', // Chờ Invoicing xác nhận
                    'created_at'                => now(),
                    'updated_at'                => now(),
                ]);

                $totalTransferred += $effectiveMinutes;
            }

            return [
                'allocation_id'  => $allocationId,
                'status'         => 'pending_confirmation',
                'total_minutes'  => $totalTransferred,
                'idempotent_hit' => false,
            ];
        });
    }

    /**
     * Báo cáo tổng hợp theo công thức chuẩn T015 (report-sample.md)
     */
    public function buildPeriodReportSummary(int $companyId, int $periodId): array
    {
        $lines = DB::table('tsh_submission_lines')
            ->where('company_id', $companyId)
            ->where('period_id', $periodId)
            ->whereIn('status', ['approved', 'locked'])
            ->get();

        $approvedTotal  = 0;
        $internalTotal  = 0;
        $billableTotal  = 0;
        $confirmedTotal = 0;

        foreach ($lines as $line) {
            $appliedDelta = (int) DB::table('tsh_corrections')
                ->where('entry_id', $line->entry_id)
                ->where('status', 'applied')
                ->sum('delta_minutes');

            $effective = (int) $line->approved_minutes + $appliedDelta;
            $approvedTotal += $effective;

            if ($line->is_billable) {
                $billableTotal += $effective;
                $confirmedTotal += (int) DB::table('tsh_billing_lines')
                    ->where('entry_id', $line->entry_id)
                    ->where('status', 'confirmed')
                    ->sum('billable_minutes');
            } else {
                $internalTotal += $effective;
            }
        }

        // Kiểm tra bất biến theo report-sample.md: Đã duyệt = Nội bộ + Tính phí; Còn tính phí = Tính phí - Đã chuyển
        return [
            'approved_minutes'            => $approvedTotal,
            'internal_approved_minutes'   => $internalTotal,
            'billable_approved_minutes'   => $billableTotal,
            'transferred_minutes'         => $confirmedTotal,
            'remaining_billable_minutes'  => $billableTotal - $confirmedTotal,
        ];
    }
}
