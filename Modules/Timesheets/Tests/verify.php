<?php
// From a development checkout of ERP.Core: php Modules/Timesheets/Tests/verify.php
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Timesheets\Services\DraftEntries;
use Modules\Timesheets\Services\TimePolicy;

require __DIR__.'/bootstrap.php';

function visit(?User $user, array $payload = [], string $query = ''): \Symfony\Component\HttpFoundation\Response
{
    global $kernel;
    Auth::forgetGuards();
    if ($user) {
        Auth::guard('web')->setUser($user);
    }
    $url = 'http://localhost/modules/timesheets'.($payload ? '/entries' : $query);
    $request = Request::create($url, $payload ? 'POST' : 'GET', $payload, [], [], ['HTTP_ACCEPT' => 'application/json']);
    return $kernel->handle($request);
}

$data = [
    'day' => '2026-12-23', 'assignment' => '1:1', 'start' => '09:00', 'end' => '10:00',
    'description' => '<b>Private</b>', 'billable' => '1', 'request_id' => (string) Str::uuid(),
    'user_id' => $other->id, 'status' => 'approved',
];
$change = fn (array $overrides) => $overrides + ['request_id' => (string) Str::uuid()] + $data;
$day = '?day=2026-12-23';
check(visit(null)->getStatusCode() === 401, 'guest denied');
check(visit($other, $data)->getStatusCode() === 403, 'permission required');
$other->givePermissionTo($permission);
check(visit($owner, $data)->getStatusCode() === 302, 'first draft');
$draft = DB::table('tsh_entries')->first();
check($draft->user_id === $owner->id && $draft->status === 'draft', 'server sets owner and status');
check(visit($owner, $data)->getStatusCode() === 302, 'retry accepted');
check(visit($owner, ['end' => '11:00'] + $data)->getStatusCode() === 409, 'different payload on retry');
check(visit($owner, $change(['assignment' => '3:1']))->getStatusCode() === 403, 'foreign assignment denied');
check(visit($owner, $change(['assignment' => '2:9']))->getStatusCode() === 409, 'stale assignment');
foreach ([
    'negative' => ['end' => '08:45'],
    'zero' => ['end' => '09:00'],
    'bad hour' => ['start' => '24:00'],
    'missing period' => ['day' => '2026-12-31'],
    'cross-task overlap' => ['assignment' => '2:1', 'start' => '09:59', 'end' => '10:45'],
    'enclosing overlap' => ['start' => '08:00', 'end' => '11:00'],
] as $label => $changes) {
    check(visit($owner, $change($changes))->getStatusCode() === 422, $label);
}
$next = $change(['start' => '10:00', 'end' => '10:45', 'billable' => '0']);
DB::table('tsh_periods')->where('id', $period)->update(['status' => 'locked']);
check(visit($owner, $next)->getStatusCode() === 422, 'locked period');
DB::table('tsh_periods')->where('id', $period)->update(['status' => 'open']);
check(visit($owner, $next)->getStatusCode() === 302, 'adjacent interval allowed');
check(DB::table('tsh_entries')->count() === 2 && DB::table('tsh_events')->count() === 2, 'no duplicate drafts or events');
$page = visit($owner, [], $day);
check($page->getStatusCode() === 200 && str_contains($page->getContent(), '&lt;b&gt;Private&lt;/b&gt;'), 'render and escape notes');
foreach (['1 giờ 45 phút', '1 giờ', '45 phút'] as $total) {
    check(str_contains($page->getContent(), '<strong>'.$total.'</strong>'), 'total '.$total);
}
check(!str_contains(visit($other, [], $day)->getContent(), 'Private'), 'private to owner');
check(!str_contains(visit($owner, [], '?day=2026-12-24')->getContent(), 'Private'), 'filter by day');
$weekly = app(DraftEntries::class);
check((int) $weekly->minutesByDay($owner->id, '2026-12-21', '2026-12-27')->get('2026-12-23') === 105, 'weekly minutes by day');
check($weekly->minutesByDay($other->id, '2026-12-21', '2026-12-27')->isEmpty(), 'weekly totals private to owner');
check($weekly->minutesByDay($owner->id, '2026-12-28', '2027-01-03')->isEmpty(), 'weekly totals respect date range');
check(str_contains($page->getContent(), 'aria-current="date"')
    && str_contains($page->getContent(), '<b>1 giờ 45 phút</b>'), 'weekly navigation and total');
function assetResponse(?User $user, string $file): \Symfony\Component\HttpFoundation\Response
{
    global $kernel;
    Auth::forgetGuards();
    if ($user) {
        Auth::guard('web')->setUser($user);
    }
    return $kernel->handle(Request::create('http://localhost/modules/timesheets/assets/'.$file, 'GET',
        [], [], [], ['HTTP_ACCEPT' => 'application/json']));
}
$css = assetResponse($owner, 'timesheets.css');
$js = assetResponse($owner, 'timesheets.js');
check($css->getStatusCode() === 200 && str_starts_with($css->headers->get('Content-Type'), 'text/css'), 'CSS asset');
check($js->getStatusCode() === 200 && str_starts_with($js->headers->get('Content-Type'), 'text/javascript'), 'JavaScript asset');
check(assetResponse($owner, 'other.txt')->getStatusCode() === 404, 'unknown asset denied');
check(assetResponse(null, 'timesheets.css')->getStatusCode() === 401, 'guest asset denied');
check(visit($owner, $change(['day' => '2026-12-16']))->getStatusCode() === 422, 'previous week locked');
foreach ([
    ['2026-12-23', '10:45', '21:00', 302], // 105 + 615 = 720
    ['2026-12-23', '21:00', '21:01', 422],
    ['2026-12-24', '23:00', '01:00', 302],
    ['2026-12-25', '00:59', '01:30', 422],
    ['2026-12-25', '01:00', '02:00', 302],
    ['2026-12-27', '00:00', '00:30', 302],
    ['2026-12-26', '23:00', '00:01', 422],
] as [$date, $start, $end, $expected]) {
    $post = $change(['day' => $date, 'start' => $start, 'end' => $end]);
    check(visit($owner, $post)->getStatusCode() === $expected, "$date $start - $end");
}
check(DB::table('tsh_entries')->where('work_date', '2026-12-24')->value('end_minute') === 1500, 'night shift anchored');
check(TimePolicy::week('2026-12-27') === [
    'starts_on' => '2026-12-21', 'ends_on' => '2026-12-27',
    'remind_submit' => '2026-12-28', 'remind_approve' => '2026-12-30',
], 'weekly reminders');
foreach ([1 => 15, 900 => 15, 901 => 30] as $seconds => $expected) {
    check(TimePolicy::timerMinutes($seconds) === $expected, "round $seconds seconds");
}
$timer = [
    'run_id' => (string) Str::uuid(), 'user_id' => $owner->id, 'assignment_id' => 1, 'assignment_version' => 1,
    'started_at' => '2026-12-23 01:00:00', 'work_date' => '2026-12-23', 'timezone' => 'Asia/Ho_Chi_Minh',
];
$runs = DB::table('tsh_timer_runs');
$runs->insert($timer);
$second = ['run_id' => (string) Str::uuid()] + $timer;
checkUnique('tsh_timer_runs', $second);
$runs->insert(['user_id' => $other->id, 'assignment_id' => 3, 'run_id' => (string) Str::uuid()] + $timer);
(clone $runs)->where('run_id', $timer['run_id'])->update([
    'status' => 'stopped', 'slot' => $timer['run_id'], 'stopped_at' => '2026-12-23 01:15:00', 'rounded_minutes' => 15,
]);
$runs->insert($second);
check($runs->where('status', 'running')->count() === 2, 'release slot and run independently');

DB::table('tsh_assignments')->where('id', 1)->update(['active' => false]);
check(visit($owner, $change(['start' => '11:00', 'end' => '12:00']))->getStatusCode() === 403, 'revoked assignment');
DB::table('system_modules')->insert(['code' => 'Timesheets', 'label' => 'Timesheets', 'enabled' => false]);
check(visit($owner, [], $day)->getStatusCode() === 404, 'module disabled');
rollbackModule();
echo "$checks checks passed.\n";
