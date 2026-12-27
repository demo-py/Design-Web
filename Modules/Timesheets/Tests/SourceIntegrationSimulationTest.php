<?php
// Run from ERP.Core. Uses only the isolated database created by bootstrap.php.
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Timesheets\Services\DraftEntries;
use Modules\Timesheets\Tests\Support\SimulatedSourceGateway;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

require __DIR__.'/bootstrap.php';

function sourceEvent(string $type, string $ref, array $payload, int $version = 1): array
{
    return ['schema_version' => 1, 'event_id' => (string) Str::uuid(), 'company_ref' => 'C1',
        'source_ref' => $ref, 'source_version' => $version, 'occurred_at' => '2026-12-23T09:00:00+07:00',
        'correlation_id' => 'test-'.$ref, 'type' => $type, 'payload' => $payload];
}

function rejectedSource(callable $call, string $message): void
{
    try {
        $call();
        check(false, $message);
    } catch (DomainException $e) {
        check(true, $message);
    }
}

$gateway = new SimulatedSourceGateway();
$employee = ['employee_ref' => 'EMP-1', 'user_id' => $owner->id, 'active' => true,
    'effective_from' => '2026-01-01', 'effective_to' => '2027-12-31', 'timezone' => 'Asia/Ho_Chi_Minh'];
$employeeEvent = sourceEvent('employee.changed', 'EMP-1', $employee);
check($gateway->receive('Employees', 'C1', $employeeEvent) === 'applied', 'T007 employee mapping');
check($gateway->receive('Employees', 'C1', $employeeEvent) === 'duplicate', 'T007 duplicate event');
rejectedSource(fn () => $gateway->receive('Project', 'C1', $employeeEvent), 'T007 wrong source denied');
rejectedSource(fn () => $gateway->receive('Employees', 'C2', $employeeEvent), 'T007 wrong tenant denied');
$changed = $employeeEvent;
$changed['payload']['active'] = false;
rejectedSource(fn () => $gateway->receive('Employees', 'C1', $changed), 'T007 changed duplicate denied');
$remapped = array_replace($employee, ['user_id' => $other->id]);
rejectedSource(fn () => $gateway->receive('Employees', 'C1', sourceEvent('employee.changed', 'EMP-1', $remapped, 2)),
    'T007 account remapping requires reconciliation');

$assignment = ['assignment_ref' => 'ASG-7', 'employee_ref' => 'EMP-1', 'project_ref' => 'P7', 'task_ref' => 'T7',
    'project_name' => 'Dự án thử', 'task_name' => 'Kiểm thử', 'active' => true,
    'valid_from' => '2026-12-21', 'valid_until' => '2026-12-27'];
$assignmentEvent = sourceEvent('assignment.changed', 'ASG-7', $assignment);
check($gateway->receive('Project', 'C1', $assignmentEvent) === 'applied', 'T007 assignment stored');
$id = $gateway->assignmentId('C1', 'ASG-7');
check(DB::table('tsh_assignments')->where('id', $id)->value('project_ref') === 'P7', 'T007 assignment mapped to Timesheets');
$draft = ['assignment_id' => $id, 'assignment_version' => 1, 'day' => '2026-12-23',
    'start' => '23:00', 'end' => '01:00', 'billable' => true, 'description' => 'Dữ liệu thử',
    'request_id' => (string) Str::uuid()];
app(DraftEntries::class)->create($owner->id, $draft);
check(DB::table('tsh_entries')->where('request_id', $draft['request_id'])->value('end_minute') === 1500,
    'T007 mapped assignment accepts overnight draft');
rejectedSource(fn () => $gateway->receive('Project', 'C1',
    sourceEvent('assignment.changed', 'ASG-7', $assignment, 3)), 'T007 missing source version denied');
$remapped = array_replace($assignment, ['task_ref' => 'T8']);
rejectedSource(fn () => $gateway->receive('Project', 'C1', sourceEvent('assignment.changed', 'ASG-7', $remapped, 2)),
    'T007 assignment remapping requires reconciliation');

$manager = array_replace($employee, ['employee_ref' => 'EMP-2', 'user_id' => $other->id]);
$gateway->receive('Employees', 'C1', sourceEvent('employee.changed', 'EMP-2', $manager));
$grant = ['company_ref' => 'C1', 'user_id' => $other->id, 'project_ref' => 'P7', 'active' => true,
    'valid_from' => '2026-12-21', 'valid_until' => '2026-12-27'];
$gateway->receive('Project', 'C1', sourceEvent('manager.changed', 'MGR-7', $grant));
check($gateway->canApprove('C1', $other->id, 'P7', '2026-12-23'), 'T007 manager in scope');
check(!$gateway->canApprove('C1', $other->id, 'P8', '2026-12-23')
    && !$gateway->canApprove('C2', $other->id, 'P7', '2026-12-23')
    && !$gateway->canApprove('C1', $other->id, 'P7', '2026-12-28'), 'T007 manager scope and expiry');
$grant['active'] = false;
$gateway->receive('Project', 'C1', sourceEvent('manager.changed', 'MGR-7', $grant, 2));
check(!$gateway->canApprove('C1', $other->id, 'P7', '2026-12-23'), 'T007 manager revoked');

$start = '2026-12-23T23:00:00+07:00';
$end = '2026-12-24T01:00:00+07:00';
check($gateway->assessSchedule('C1', 'EMP-1', $start, $end) === 'pending', 'T007 missing schedule pending');
$schedule = ['employee_ref' => 'EMP-1', 'timezone' => 'Asia/Ho_Chi_Minh', 'absence' => false,
    'intervals' => [['start' => $start, 'end' => $end]]];
$gateway->receive('Planning', 'C1', sourceEvent('schedule.published', 'EMP-1', $schedule));
check($gateway->assessSchedule('C1', 'EMP-1', $start, $end) === 'within', 'T007 overnight schedule');
check($gateway->assessSchedule('C1', 'EMP-1', $start, '2026-12-24T02:00:00+07:00') === 'outside',
    'T007 outside schedule identified for review');
$bad = $schedule;
$bad['timezone'] = 'Not/AZone';
rejectedSource(fn () => $gateway->receive('Planning', 'C1', sourceEvent('schedule.published', 'EMP-1', $bad, 2)),
    'T007 invalid timezone denied');
$bad = $schedule;
$bad['intervals'][] = ['start' => $start, 'end' => $end];
rejectedSource(fn () => $gateway->receive('Planning', 'C1', sourceEvent('schedule.published', 'EMP-1', $bad, 2)),
    'T007 overlapping schedule denied');
$schedule['absence'] = true;
$gateway->receive('Planning', 'C1', sourceEvent('schedule.published', 'EMP-1', $schedule, 2));
check($gateway->assessSchedule('C1', 'EMP-1', $start, $end) === 'outside', 'T007 changed absence respected');

$employee['active'] = false;
$gateway->receive('Employees', 'C1', sourceEvent('employee.changed', 'EMP-1', $employee, 2));
check(!DB::table('tsh_assignments')->where('id', $id)->value('active'), 'T007 employee revocation disables assignment');
$draft['request_id'] = (string) Str::uuid();
$draft['assignment_version'] = 2;
$draft['start'] = '10:00';
$draft['end'] = '11:00';
try {
    app(DraftEntries::class)->create($owner->id, $draft);
    check(false, 'T007 revoked employee cannot record');
} catch (HttpExceptionInterface $e) {
    check($e->getStatusCode() === 403, 'T007 revoked employee cannot record');
}
$assignment['active'] = false;
$gateway->receive('Project', 'C1', sourceEvent('assignment.changed', 'ASG-7', $assignment, 2));
check(!DB::table('tsh_assignments')->where('id', $id)->value('active'), 'T007 assignment revocation retained');

rollbackModule();
echo "$checks checks passed.\n";
