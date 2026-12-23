<?php
// From a development checkout of ERP.Core: php Modules/Timesheets/Tests/verify.php
use App\Models\User;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$root = dirname(__DIR__, 3);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
// Switch stores before the permission service captures its cache repository.
$app->afterBootstrapping(Illuminate\Foundation\Bootstrap\LoadConfiguration::class, function () {
    config(['cache.default' => 'array', 'session.driver' => 'array']);
});
$app->instance('request', Request::create('http://localhost'));
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();
$app->instance('env', 'testing');
config([
    'app.key' => 'base64:'.base64_encode(random_bytes(32)),
    'database.default' => 'tsh_test',
    'database.connections.tsh_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true],
    'hashing.bcrypt.rounds' => 4,
]);

$checks = 0;
function check(bool $condition, string $label): void
{
    global $checks;
    if (!$condition) {
        throw new RuntimeException('FAIL: '.$label);
    }
    $checks++;
    echo "OK  $label\n";
}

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

check(DB::connection()->getDatabaseName() === ':memory:', 'isolated test DB');
foreach (glob($root.'/database/migrations/2026_12_14_00000[012]_*.php') as $file) {
    (require $file)->up();
}
$migration = require dirname(__DIR__).'/Database/Migrations/2026_12_23_000001_create_timesheet_drafts.php';
$migration->up();

$person = fn ($name) => User::create(['name' => $name, 'email' => $name.'@example.test', 'password' => Str::random(32)]);
$owner = $person('owner');
$other = $person('other');
$permission = Permission::create(['name' => 'access Timesheets', 'guard_name' => 'web']);
$owner->givePermissionTo($permission);
$assignment = [
    'company_ref' => 'C1', 'project_ref' => 'P1', 'project_name' => 'Shop',
    'task_name' => 'CSS', 'valid_from' => '2026-12-01', 'valid_until' => '2026-12-31',
];
foreach ([[$owner, 'A'], [$owner, 'B'], [$other, 'C']] as [$user, $task]) {
    DB::table('tsh_assignments')->insert($assignment + ['user_id' => $user->id, 'task_ref' => $task]);
}
$period = ['company_ref' => 'C1', 'starts_on' => '2026-12-01', 'ends_on' => '2026-12-30', 'status' => 'open'];
DB::table('tsh_periods')->insert($period);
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
DB::table('tsh_periods')->update(['status' => 'locked']);
check(visit($owner, $next)->getStatusCode() === 422, 'locked period');
DB::table('tsh_periods')->update(['status' => 'open']);
check(visit($owner, $next)->getStatusCode() === 302, 'adjacent interval allowed');
check(DB::table('tsh_entries')->count() === 2 && DB::table('tsh_events')->count() === 2, 'no duplicate drafts or events');
$page = visit($owner, [], $day);
check($page->getStatusCode() === 200 && str_contains($page->getContent(), '&lt;b&gt;Private&lt;/b&gt;'), 'render and escape notes');
foreach (['1 giờ 45 phút', '1 giờ', '45 phút'] as $total) {
    check(str_contains($page->getContent(), '<strong>'.$total.'</strong>'), 'total '.$total);
}
check(!str_contains(visit($other, [], $day)->getContent(), 'Private'), 'private to owner');
check(!str_contains(visit($owner, [], '?day=2026-12-24')->getContent(), 'Private'), 'filter by day');
DB::table('tsh_assignments')->where('id', 1)->update(['active' => false]);
check(visit($owner, $change(['start' => '11:00', 'end' => '12:00']))->getStatusCode() === 403, 'revoked assignment');
DB::table('system_modules')->insert(['code' => 'Timesheets', 'label' => 'Timesheets', 'enabled' => false]);
check(visit($owner, [], $day)->getStatusCode() === 404, 'module disabled');
$migration->down();
check(!Illuminate\Support\Facades\Schema::hasTable('tsh_entries'), 'rollback');
echo "$checks checks passed.\n";
