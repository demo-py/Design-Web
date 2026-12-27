<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Timesheets\Services\SourceBridge;
use Modules\Timesheets\Services\DraftEntries;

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
    'intervals' => [['start' => '2026-12-23T08:00:00+07:00', 'end' => '2026-12-23T17:00:00+07:00']]];
$bridge->receive('Planning', 'C1', bridgeEvent('schedule.published', 'EMP-1', $schedule));
check($bridge->projection('C1')->assessSchedule('C1', 'EMP-1', '2026-12-23T09:00:00+07:00', '2026-12-23T10:00:00+07:00') === 'within', 'schedule persisted');
$employee['active'] = false;
$bridge->receive('Employees', 'C1', bridgeEvent('employee.changed', 'EMP-1', $employee, 2));
check(!DB::table('tsh_assignments')->where('id', $id)->value('active'), 'revocation persisted');
rollbackModule();
echo "$checks checks passed.\n";
