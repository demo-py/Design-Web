<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Timesheets\Services\SourceBridge;
use Modules\Timesheets\Services\DraftEntries;
use Modules\Timesheets\Services\SubmissionService;
use Modules\Timesheets\Services\BillingReconciliationService;
use Spatie\Permission\Models\Permission;

require __DIR__.'/bootstrap.php';

function bridgeEvent(string $type, string $ref, array $payload, int $version = 1): array
{
    return ['schema_version' => 1, 'event_id' => (string) Str::uuid(), 'company_ref' => 'C1',
        'source_ref' => $ref, 'source_version' => $version, 'occurred_at' => '2026-12-23T09:00:00+07:00',
        'correlation_id' => 'bridge-test', 'type' => $type, 'payload' => $payload];
}

$bridge = app(SourceBridge::class);
$employee = ['employee_ref' => 'EMP-1', 'user_id' => $owner->id, 'active' => true,
    'effective_from' => '2026-01-01', 'effective_to' => '2027-12-31', 'timezone' => 'Asia/Ho_Chi_Minh'];
$event = bridgeEvent('employee.changed', 'EMP-1', $employee);
check($bridge->receive('Employees', 'C1', $event) === 'applied', 'employee imported');
check(app(SourceBridge::class)->receive('Employees', 'C1', $event) === 'duplicate', 'durable duplicate');
try {
    $bridge->receive('Project', 'C1', $event);
    check(false, 'wrong source blocked');
} catch (DomainException) { check(true, 'wrong source blocked'); }
$assignment = ['assignment_ref' => 'ASG-1', 'employee_ref' => 'EMP-1', 'project_ref' => 'P1',
    'task_ref' => 'T1', 'project_name' => 'Project', 'task_name' => 'Task', 'active' => true,
    'valid_from' => '2026-01-01', 'valid_until' => '2027-12-31'];
check($bridge->receive('Project', 'C1', bridgeEvent('assignment.changed', 'ASG-1', $assignment)) === 'applied', 'assignment imported');
$id = $bridge->projection('C1')->assignmentIds('C1')[0];
check(DB::table('tsh_assignments')->where('id', $id)->where('active', true)->exists(), 'assignment stored');
$manager = ['company_ref' => 'C1', 'user_id' => $other->id, 'project_ref' => 'P1',
    'active' => true, 'valid_from' => '2026-01-01', 'valid_until' => '2027-12-31'];
$bridge->receive('Project', 'C1', bridgeEvent('manager.changed', 'M1', $manager));
check($bridge->projection('C1')->canApprove('C1', $other->id, 'P1', '2026-12-23') === false, 'unknown employee cannot approve');
$managerEmployee = ['employee_ref' => 'EMP-2', 'user_id' => $other->id, 'active' => true,
    'effective_from' => '2026-01-01', 'effective_to' => '2027-12-31', 'timezone' => 'Asia/Ho_Chi_Minh'];
$bridge->receive('Employees', 'C1', bridgeEvent('employee.changed', 'EMP-2', $managerEmployee));
check($bridge->projection('C1')->canApprove('C1', $other->id, 'P1', '2026-12-23'), 'active manager scope');
check(!$bridge->projection('C1')->canApprove('C1', $other->id, 'P2', '2026-12-23'), 'other project denied');
$manager['active'] = false;
$bridge->receive('Project', 'C1', bridgeEvent('manager.changed', 'M1', $manager, 2));
check(!$bridge->projection('C1')->canApprove('C1', $other->id, 'P1', '2026-12-23'), 'manager revocation persisted');
$schedule = ['employee_ref' => 'EMP-1', 'timezone' => 'Asia/Ho_Chi_Minh', 'absence' => false,
    'coverage_from' => '2026-12-21', 'coverage_until' => '2026-12-27',
    'intervals' => [['start' => '2026-12-23T08:00:00+07:00', 'end' => '2026-12-23T17:00:00+07:00']]];
$bridge->receive('Planning', 'C1', bridgeEvent('schedule.published', 'EMP-1', $schedule));
check($bridge->projection('C1')->assessSchedule('C1', 'EMP-1', '2026-12-23T09:00:00+07:00', '2026-12-23T10:00:00+07:00') === 'within', 'schedule persisted');
$draft = ['assignment_id' => $id, 'assignment_version' => 1, 'day' => '2026-12-23',
    'start' => '09:00', 'end' => '10:00', 'billable' => true, 'description' => 'Work',
    'request_id' => (string) Str::uuid()];
app(DraftEntries::class)->create($owner->id, $draft);
$entry = DB::table('tsh_entries')->where('assignment_id', $id)->first();
$submit = app(SubmissionService::class);
$requestId = (string) Str::uuid();
$items = [['id' => $entry->id, 'version' => 1]];
Illuminate\Support\Facades\Auth::guard('web')->setUser($owner);
$request = Illuminate\Http\Request::create('http://localhost/modules/timesheets/companies/C1/periods/'.$period.'/submit',
    'POST', ['request_id' => $requestId, 'entries' => $items], [], [], ['HTTP_ACCEPT' => 'application/json']);
$response = $kernel->handle($request);
check($response->getStatusCode() === 200, 'submission route authorized');
$result = json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR);
check($result['status'] === 'pending' && DB::table('tsh_submission_lines')->where('entry_id', $entry->id)
    ->whereNotNull('planning_review')->exists(), 'submission stores Planning review');
check($submit->submit($owner->id, 'C1', $period, $requestId, $items)['submission_id'] === $result['submission_id'], 'submission replay');
$draft['start'] = '18:00';
$draft['end'] = '19:00';
$draft['request_id'] = (string) Str::uuid();
app(DraftEntries::class)->create($owner->id, $draft);
$outside = DB::table('tsh_entries')->where('assignment_id', $id)->where('start_minute', 1080)->first();
try {
    $submit->submit($owner->id, 'C1', $period, (string) Str::uuid(), [['id' => $outside->id, 'version' => 1]]);
    check(false, 'outside schedule requires reason');
} catch (Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
    check($e->getStatusCode() === 422, 'outside schedule requires reason');
}
$submit->submit($owner->id, 'C1', $period, (string) Str::uuid(),
    [['id' => $outside->id, 'version' => 1, 'reason' => 'Work outside schedule']]);
check(DB::table('tsh_submission_lines')->where('entry_id', $outside->id)->exists(), 'outside schedule with reason submitted');
$manager['active'] = true;
$bridge->receive('Project', 'C1', bridgeEvent('manager.changed', 'M1', $manager, 3));
$other->givePermissionTo(Permission::findOrCreate('access Timesheets', 'web'));
$other->givePermissionTo(Permission::findOrCreate('approve Timesheets C1/P1', 'web'));
$line = DB::table('tsh_submission_lines')->where('entry_id', $entry->id)->first();
Illuminate\Support\Facades\Auth::guard('web')->setUser($other);
$url = 'http://localhost/modules/timesheets/submission-lines/'.$line->id.'/approve';
$request = Illuminate\Http\Request::create($url, 'POST', ['version' => 1], [], [], ['HTTP_ACCEPT' => 'application/json']);
check($kernel->handle($request)->getStatusCode() === 200, 'source-scoped manager approves');
$schedule['coverage_until'] = '2027-01-03';
$bridge->receive('Planning', 'C1', bridgeEvent('schedule.published', 'EMP-1', $schedule, 2));
$outsideLine = DB::table('tsh_submission_lines')->where('entry_id', $outside->id)->first();
$request = Illuminate\Http\Request::create('http://localhost/modules/timesheets/submission-lines/'.$outsideLine->id.'/approve',
    'POST', ['version' => 1], [], [], ['HTTP_ACCEPT' => 'application/json']);
check($kernel->handle($request)->getStatusCode() === 409, 'changed Planning snapshot blocks approval');
check($bridge->projection('C1')->assessEntry('C1', $id, '2027-01-04', 540, 600, 'Asia/Ho_Chi_Minh')['status'] === 'pending',
    'uncovered day remains pending');
$billing = app(BillingReconciliationService::class);
$approvedVersion = (int) DB::table('tsh_entries')->find($entry->id)->version;
$correction = $billing->requestCorrection('C1', $entry->id, $approvedVersion, $owner->id, -5, 'Correction', (string) Str::uuid());
$manager['active'] = false;
$bridge->receive('Project', 'C1', bridgeEvent('manager.changed', 'M1', $manager, 4));
foreach (['approve', 'reject'] as $action) {
    try {
        if ($action === 'approve') {
            $billing->approveCorrection('C1', $correction['id'], $other->id, 1);
        } else {
            $billing->rejectCorrection('C1', $correction['id'], $other->id, 1, 'Reason');
        }
        check(false, 'revoked manager cannot '.$action.' correction');
    } catch (RuntimeException $e) {
        check(str_contains($e->getMessage(), '403')
            && DB::table('tsh_corrections')->find($correction['id'])->status === 'pending',
            'revoked manager cannot '.$action.' correction');
    }
}
$employee['active'] = false;
$bridge->receive('Employees', 'C1', bridgeEvent('employee.changed', 'EMP-1', $employee, 2));
check(!DB::table('tsh_assignments')->where('id', $id)->value('active'), 'revocation persisted');
rollbackModule();
echo "$checks checks passed.\n";
