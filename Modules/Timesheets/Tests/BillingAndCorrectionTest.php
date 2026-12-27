<?php
// Isolated SQLite integration checks. Run from ERP.Core with the Timesheets module installed.
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Timesheets\Services\BillingReconciliationService;
use Modules\Timesheets\Services\DraftEntries;
use Spatie\Permission\Models\Permission;

require __DIR__.'/bootstrap.php';

$reviewer = $other;
foreach (['approve', 'export', 'report', 'reconcile'] as $action) {
    $reviewer->givePermissionTo(Permission::findOrCreate("$action Timesheets C1/P1", 'web'));
}
$batch = DB::table('tsh_submissions')->insertGetId([
    'user_id' => $owner->id, 'period_id' => $period, 'period_version' => 1,
    'request_id' => (string) Str::uuid(), 'submitted_at' => now(), 'status' => 'approved',
]);
$entries = [];
foreach ([['09:00', '11:00', true], ['11:00', '12:00', false]] as [$start, $end, $billable]) {
    $uuid = (string) Str::uuid();
    app(DraftEntries::class)->create($owner->id, [
        'assignment_id' => 1, 'assignment_version' => 1, 'day' => '2026-12-23',
        'start' => $start, 'end' => $end, 'billable' => $billable,
        'description' => 'Fixture', 'request_id' => $uuid,
    ]);
    $id = DB::table('tsh_entries')->where('request_id', $uuid)->value('id');
    DB::table('tsh_entries')->where('id', $id)->update(['status' => 'approved', 'version' => 3]);
    $entries[] = $id;
    DB::table('tsh_submission_lines')->insert([
        'submission_id' => $batch, 'entry_id' => $id, 'entry_version' => 2,
        'company_ref' => 'C1', 'project_ref' => 'P1', 'minutes' => $billable ? 120 : 60,
        'billable' => $billable, 'status' => 'approved',
    ]);
}
$service = new BillingReconciliationService();
$contract = ['ref' => 'H1', 'version' => 'v1', 'rate' => 120000, 'currency' => 'VND'];
$request = (string) Str::uuid();
try {
    $service->handoffBillableHours($request, 'C1', 'P1', $period, $owner->id, $entries, $contract);
    check(false, 'unauthorized export blocked');
} catch (RuntimeException $e) {
    check(str_contains($e->getMessage(), '403'), 'unauthorized export blocked');
}
$handoff = $service->handoffBillableHours($request, 'C1', 'P1', $period, $reviewer->id, $entries, $contract);
check($handoff['total_minutes'] === 120, 'T014 excludes internal time');
$retry = $service->handoffBillableHours($request, 'C1', 'P1', $period, $reviewer->id, $entries, $contract);
check($retry['idempotent_hit'] && $retry['batch_id'] === $handoff['batch_id'], 'T014 retry does not duplicate');
try {
    $service->handoffBillableHours($request, 'C1', 'P1', $period, $reviewer->id, $entries, array_merge($contract, ['rate' => 1]));
    check(false, 'changed payload rejected');
} catch (RuntimeException $e) {
    check(str_contains($e->getMessage(), '409'), 'changed payload rejected');
}
$service->confirmBatch('C1', 'P1', $handoff['batch_id'], $reviewer->id, 'INV8');
$correction = $service->requestCorrection('C1', $entries[0], 3, $owner->id, -30, 'Trùng giờ', (string) Str::uuid());
$approved = $service->approveCorrection('C1', $correction['id'], $reviewer->id, 1);
check($approved['status'] === 'reconciling' && $approved['invoice_ref'] === 'INV8', 'T013 invoice correction waits for reconciliation');
check((int) DB::table('tsh_submission_lines')->where('entry_id', $entries[0])->value('minutes') === 120, 'original snapshot unchanged');
$internalCorrection = $service->requestCorrection('C1', $entries[1], 3, $owner->id, -30, 'Sai thời lượng', (string) Str::uuid());
$internalApproved = $service->approveCorrection('C1', $internalCorrection['id'], $reviewer->id, 1);
check($internalApproved['status'] === 'applied', 'T013 applies unbilled correction');
$summary = $service->buildPeriodReportSummary('C1', 'P1', $period, $reviewer->id);
check($summary['approved_minutes'] === 150 && $summary['internal_approved_minutes'] === 30
    && $summary['billable_approved_minutes'] === 120 && $summary['transferred_minutes'] === 120,
    'T015 reports effective and transferred minutes separately');
rollbackModule();
echo "$checks checks passed.\n";
