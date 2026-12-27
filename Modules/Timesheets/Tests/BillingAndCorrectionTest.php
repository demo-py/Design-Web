<?php

namespace Modules\Timesheets\Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Timesheets\Services\BillingReconciliationService;
use Tests\TestCase;

class BillingAndCorrectionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Ca nghiệm thu AC-04 (INV8): Xin sửa 480 phút (8h) đã lập hóa đơn xuống 360 phút (6h)
     */
    public function test_ac04_correction_on_invoiced_entry_preserves_original_and_reconciles(): void
    {
        $service = new BillingReconciliationService();

        DB::table('tsh_submission_lines')->insert([
            'company_id' => 1, 'project_id' => 10, 'period_id' => 1, 'user_id' => 101,
            'entry_id' => 5001, 'work_date' => '2026-12-22', 'approved_minutes' => 480,
            'is_billable' => true, 'status' => 'locked', 'version' => 1,
        ]);

        DB::table('tsh_billing_lines')->insert([
            'company_id' => 1, 'project_id' => 10, 'period_id' => 1,
            'allocation_id' => 'ALLOC-08', 'request_id' => 'REQ-INV8',
            'entry_id' => 5001, 'entry_version' => 1, 'billable_minutes' => 480,
            'unit_rate' => 100000, 'rate_version' => 'v1', 'amount' => 800000,
            'status' => 'confirmed', 'invoice_ref' => 'INV8',
        ]);

        // Tạo phiếu giảm -120 phút
        $correction = $service->requestCorrection(
            1, 5001, 1, 101, -120, 'Giảm do trùng thời gian', 'REQ-CORR-01'
        );
        $this->assertEquals('INV8', $correction['invoice_ref']);
        $this->assertEquals(360, $correction['new_minutes']);

        // Quản lý duyệt -> chuyển reconciling chờ chứng từ bù trừ
        $approved = $service->approveCorrection($correction['id'], 202, 1);
        $this->assertEquals('reconciling', $approved['status']);

        // Giờ gốc trên tsh_submission_lines vẫn giữ nguyên 480 phút
        $original = DB::table('tsh_submission_lines')->where('entry_id', 5001)->first();
        $this->assertEquals(480, $original->approved_minutes);
    }

    /**
     * Ca nghiệm thu AC-05: Chuyển 2 giờ (120p) tính phí, giữ 1 giờ (60p) nội bộ, gửi lại không tăng giờ
     */
    public function test_ac05_handoff_excludes_internal_hours_and_enforces_idempotency(): void
    {
        $service = new BillingReconciliationService();

        DB::table('tsh_submission_lines')->insert([
            [
                'company_id' => 1, 'project_id' => 10, 'period_id' => 1, 'user_id' => 101,
                'entry_id' => 6001, 'work_date' => '2026-12-23', 'approved_minutes' => 120,
                'is_billable' => true, 'status' => 'approved', 'version' => 1,
                'approved_external_comment' => 'Kiểm thử giỏ hàng.', 'ai_comment_approved_by' => 202,
            ],
            [
                'company_id' => 1, 'project_id' => 10, 'period_id' => 1, 'user_id' => 101,
                'entry_id' => 6002, 'work_date' => '2026-12-23', 'approved_minutes' => 60,
                'is_billable' => false, 'status' => 'approved', 'version' => 1,
                'approved_external_comment' => null, 'ai_comment_approved_by' => null,
            ],
        ]);

        $rates = [10 => ['rate' => 120000, 'version' => 'v1']];

        // Gửi lần 1
        $res1 = $service->handoffBillableHours('REQ-HANDOFF-01', 'ALLOC-01', 1, 10, 1, [6001, 6002], $rates);
        $this->assertEquals(120, $res1['total_minutes']); // Chỉ chuyển 120p tính phí, bỏ 60p nội bộ
        $this->assertEquals('pending_confirmation', $res1['status']); // Giữ chờ đối soát

        // Gửi lặp lần 2 cùng request_id -> không tăng số giờ
        $res2 = $service->handoffBillableHours('REQ-HANDOFF-01', 'ALLOC-01', 1, 10, 1, [6001, 6002], $rates);
        $this->assertTrue($res2['idempotent_hit']);
        $this->assertEquals(120, $res2['total_minutes']);
    }
}
