<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Timesheets\Services\DraftEntries;
use Spatie\Permission\Models\Permission;

require __DIR__.'/bootstrap.php';

function approve($actor, int $line, int $version = 1): int
{
    global $kernel;
    Auth::forgetGuards();
    if ($actor) {
        Auth::guard('web')->setUser($actor);
    }
    // Deliberately claim P1 in the payload, even for a P2 line.
    $url = "http://localhost/modules/timesheets/submission-lines/$line/approve";
    $request = Request::create($url, 'POST', ['version' => $version, 'project_ref' => 'P1'],
        [], [], ['HTTP_ACCEPT' => 'application/json']);
    return $kernel->handle($request)->getStatusCode();
}

$batch = DB::table('tsh_submissions')->insertGetId([
    'user_id' => $owner->id, 'period_id' => $period, 'period_version' => 1,
    'request_id' => (string) Str::uuid(), 'submitted_at' => now(),
]);
foreach ([1 => 'P1', 2 => 'P2'] as $id => $project) {
    app(DraftEntries::class)->create($owner->id, [
        'assignment_id' => $id, 'assignment_version' => 1, 'day' => '2026-12-23',
        'start' => "0{$id}:00", 'end' => "0{$id}:45", 'billable' => $id === 1,
        'description' => 'Fixture', 'request_id' => (string) Str::uuid(),
    ]);
    DB::table('tsh_entries')->where('id', $id)->update(['status' => 'submitted', 'version' => 2]);
    DB::table('tsh_submission_lines')->insert([
        'submission_id' => $batch, 'entry_id' => $id, 'entry_version' => 2, 'minutes' => 45,
        'company_ref' => 'C1', 'project_ref' => $project, 'billable' => $id === 1,
    ]);
}
$other->givePermissionTo($permission);
$p1 = Permission::findOrCreate('approve Timesheets C1/P1', 'web');
$owner->givePermissionTo($p1);
check(approve(null, 1) === 401, 'guest cannot approve');
check(approve($owner, 1) === 403, 'no self approval');
$other->givePermissionTo(Permission::findOrCreate('approve Timesheets C2/P1', 'web'));
check(approve($other, 1) === 403, 'wrong company');
$other->givePermissionTo($p1);
check(approve($other, 2) === 403, 'wrong project, forged request');
check(approve($other, 1, 3) === 409, 'stale decision');
DB::table('tsh_entries')->where('id', 1)->update(['period_version' => 2]);
check(approve($other, 1) === 409, 'entry no longer matches submitted period version');
DB::table('tsh_entries')->where('id', 1)->update(['period_version' => 1]);
DB::table('tsh_periods')->where('id', $period)->update(['status' => 'locked']);
check(approve($other, 1) === 409, 'locked period');
DB::table('tsh_periods')->where('id', $period)->update(['status' => 'open']);
check(DB::table('tsh_events')->where('action', 'entry.approved')->doesntExist(), 'denials leave no approval');
check(approve($other, 1) === 200, 'P1 reviewer');
check(approve($other, 1) === 409, 'replay blocked');
check(DB::table('tsh_submissions')->find($batch)->status === 'pending'
    && DB::table('tsh_submission_lines')->find(2)->status === 'pending'
    && DB::table('tsh_entries')->find(1)->status === 'approved', 'partial approval');
$other->givePermissionTo(Permission::findOrCreate('approve Timesheets C1/P2', 'web'));
check(approve($other, 2) === 200 && DB::table('tsh_submissions')->find($batch)->status === 'approved',
    'last decision completes submission');
check(DB::table('tsh_events')->where(['action' => 'entry.approved', 'actor_id' => $other->id])->count() === 2,
    'one audit event per approval');

$correction = [
    'entry_id' => 1, 'entry_version' => 3, 'requested_by' => $owner->id, 'request_id' => (string) Str::uuid(),
    'original_minutes' => 45, 'delta_minutes' => -5, 'reason' => 'Sai giờ kết thúc',
];
DB::table('tsh_corrections')->insert($correction);
checkUnique('tsh_corrections', $correction);
$bill = [
    'company_ref' => 'C1', 'period_id' => $period, 'created_by' => $other->id,
    'request_id' => (string) Str::uuid(), 'contract_ref' => 'H1', 'currency' => 'VND',
];
$billId = DB::table('tsh_billing_batches')->insertGetId($bill);
checkUnique('tsh_billing_batches', $bill);
$part = [
    'batch_id' => $billId, 'submission_line_id' => 1, 'allocation_id' => (string) Str::uuid(),
    'offset_minutes' => 0, 'minutes' => 30, 'rate_version' => 'v1', 'hourly_rate' => 120000,
];
DB::table('tsh_billing_lines')->insert($part);
checkUnique('tsh_billing_lines', ['allocation_id' => (string) Str::uuid()] + $part);
rollbackModule();
echo "$checks checks passed.\n";
