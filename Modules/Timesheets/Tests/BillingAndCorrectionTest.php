<?php
// Isolated SQLite integration checks. Run from ERP.Core with the Timesheets module installed.
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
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
    $service->requestCorrection('C1', $entries[0], 3, $owner->id, 600, 'Vượt giới hạn', (string) Str::uuid());
    check(false, 'daily limit enforced');
} catch (RuntimeException $e) {
    check(str_contains($e->getMessage(), 'giới hạn'), 'daily limit enforced');
}
$pending = $service->requestCorrection('C1', $entries[0], 3, $owner->id, -10, 'Kiểm tra lại', (string) Str::uuid());
try {
    $service->handoffBillableHours($request, 'C1', 'P1', $period, $reviewer->id, $entries, $contract);
    check(false, 'handoff blocked while correction pending');
} catch (RuntimeException $e) {
    check(str_contains($e->getMessage(), '409'), 'handoff blocked while correction pending');
}
try {
    $service->rejectCorrection('C1', $pending['id'], $owner->id, 1, 'Từ chối');
    check(false, 'unauthorized correction rejection blocked');
} catch (RuntimeException $e) {
    check(str_contains($e->getMessage(), '403'), 'unauthorized correction rejection blocked');
}
try {
    $service->rejectCorrection('C1', $pending['id'], $reviewer->id, 1, '  ');
    check(false, 'rejection requires reason');
} catch (RuntimeException $e) {
    check(str_contains($e->getMessage(), 'lý do'), 'rejection requires reason');
}
$rejected = $service->rejectCorrection('C1', $pending['id'], $reviewer->id, 1, 'Đã đối chiếu, giờ đúng');
check($rejected['status'] === 'rejected' && $rejected['decision_reason'] === 'Đã đối chiếu, giờ đúng'
    && $rejected['reviewer_id'] === $reviewer->id, 'rejection records reason and reviewer');
try {
    $service->approveCorrection('C1', $pending['id'], $reviewer->id, 1);
    check(false, 'rejected correction cannot be approved');
} catch (RuntimeException $e) {
    check(str_contains($e->getMessage(), '409'), 'rejected correction cannot be approved');
}
try {
    $service->handoffBillableHours($request, 'C1', 'P1', $period, $owner->id, $entries, $contract);
    check(false, 'unauthorized export blocked');
} catch (RuntimeException $e) {
    check(str_contains($e->getMessage(), '403'), 'unauthorized export blocked');
}
try {
    $service->handoffBillableHours((string) Str::uuid(), 'C1', 'P1', $period, $reviewer->id, [$entries[0], 999999], $contract);
    check(false, 'out-of-scope entry rejected');
} catch (RuntimeException $e) {
    check(str_contains($e->getMessage(), '403'), 'out-of-scope entry rejected');
}
$handoff = $service->handoffBillableHours($request, 'C1', 'P1', $period, $reviewer->id, $entries, $contract);
check($handoff['total_minutes'] === 120, 'T014 excludes internal time');
$pendingReport = $service->buildPeriodReportSummary('C1', 'P1', $period, $reviewer->id);
check($pendingReport['reserved_minutes'] === 120 && $pendingReport['transferred_minutes'] === 0
    && $pendingReport['available_billable_minutes'] === 0, 'T015 separates pending reservations from confirmed hours');
try {
    $service->buildPeriodReportSummary('C1', 'P2', $period, $reviewer->id);
    check(false, 'cross-project report blocked');
} catch (RuntimeException $e) {
    check(str_contains($e->getMessage(), '403'), 'cross-project report blocked');
}
$retry = $service->handoffBillableHours($request, 'C1', 'P1', $period, $reviewer->id, $entries, $contract);
check($retry['idempotent_hit'] && $retry['batch_id'] === $handoff['batch_id'], 'T014 retry does not duplicate');
try {
    $service->handoffBillableHours($request, 'C1', 'P1', $period, $reviewer->id, $entries, array_merge($contract, ['rate' => 1]));
    check(false, 'changed payload rejected');
} catch (RuntimeException $e) {
    check(str_contains($e->getMessage(), '409'), 'changed payload rejected');
}
try {
    $service->handoffBillableHours($request, 'C1', 'P1', $period, $reviewer->id, [$entries[0]], $contract);
    check(false, 'changed selection rejected');
} catch (RuntimeException $e) {
    check(str_contains($e->getMessage(), '409'), 'changed selection rejected');
}
$service->confirmBatch('C1', 'P1', $handoff['batch_id'], $reviewer->id, 'INV8');
$correctionRequest = (string) Str::uuid();
$correction = $service->requestCorrection('C1', $entries[0], 3, $owner->id, -30, 'Trùng giờ', $correctionRequest);
$correctionRetry = $service->requestCorrection('C1', $entries[0], 3, $owner->id, -30, 'Trùng giờ', $correctionRequest);
check($correctionRetry['id'] === $correction['id'], 'T011 correction retry does not duplicate');
try {
    $service->requestCorrection('C1', $entries[0], 3, $owner->id, -15, 'Trùng giờ', $correctionRequest);
    check(false, 'changed correction payload rejected');
} catch (RuntimeException $e) {
    check(str_contains($e->getMessage(), '409'), 'changed correction payload rejected');
}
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

function billingVisit($user, string $method, string $path, array $data = [])
{
    global $kernel;
    Auth::forgetGuards();
    if ($user) {
        Auth::guard('web')->setUser($user);
    }
    return $kernel->handle(Request::create('http://localhost/modules/timesheets'.$path, $method, $data,
        [], [], ['HTTP_ACCEPT' => 'application/json']));
}
$reportPath = "/companies/C1/projects/P1/periods/$period/report";
check(billingVisit(null, 'GET', $reportPath)->getStatusCode() === 401, 'guest report denied');
check(billingVisit($owner, 'GET', $reportPath)->getStatusCode() === 403, 'report requires scoped permission');
$reviewer->givePermissionTo($permission);
$response = billingVisit($reviewer, 'GET', $reportPath);
check($response->getStatusCode() === 200 && $response->getData(true)['approved_minutes'] === 150
    && !str_contains($response->getContent(), 'Fixture'), 'report HTTP returns scoped aggregates without private notes');
$response = billingVisit($owner, 'POST', "/companies/C1/entries/{$entries[1]}/corrections", [
    'entry_version' => 3, 'delta_minutes' => -1, 'reason' => 'Kiểm tra', 'request_id' => (string) Str::uuid(),
]);
check($response->getStatusCode() === 200 && $response->getData(true)['status'] === 'pending', 'owner requests correction over HTTP');
$id = $response->getData(true)['id'];
$response = billingVisit($reviewer, 'POST', "/companies/C1/corrections/$id/reject", [
    'version' => 1, 'reason' => 'Giữ nguyên',
]);
check($response->getStatusCode() === 200 && $response->getData(true)['decision_reason'] === 'Giữ nguyên', 'reviewer rejects over HTTP with reason');
rollbackModule();
echo "$checks checks passed.\n";
