<?php
// Fixture for an isolated local ERP.Core database. Never populate real assignments here.
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;

if (PHP_SAPI !== 'cli') {
    exit(1);
}
$root = dirname(__DIR__, 3);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (!$app->environment('local')) {
    throw new RuntimeException('Only run in a local development database.');
}

$password = Str::random(22);
$email = 'tsh-'.Str::lower(Str::random(8)).'@example.test';
DB::transaction(function () use ($email, $password) {
    $user = User::create(['name' => 'Nhân viên thử nghiệm', 'email' => $email, 'password' => $password]);
    $user->givePermissionTo(Permission::findOrCreate('access Timesheets', 'web'));
    $scope = 'demo-'.$user->id;
    $start = today()->startOfMonth()->toDateString();
    $end = today()->endOfMonth()->toDateString();
    DB::table('tsh_periods')->insert([
        'company_ref' => $scope, 'starts_on' => $start, 'ends_on' => $end, 'status' => 'open',
    ]);
    foreach ([
        ['SHOP', 'Cửa hàng trực tuyến', 'Thiết kế trang sản phẩm'],
        ['SHOP', 'Cửa hàng trực tuyến', 'Kiểm thử giỏ hàng'],
        ['TEAM', 'Nội bộ', 'Họp nhóm'],
    ] as $i => [$project, $name, $task]) {
        DB::table('tsh_assignments')->insert([
            'company_ref' => $scope, 'user_id' => $user->id,
            'project_ref' => $project, 'project_name' => $name,
            'task_ref' => 'TASK-'.($i+1), 'task_name' => $task,
            'valid_from' => $start, 'valid_until' => $end,
        ]);
    }
});

echo "Local demo account (this month only)\nEmail: $email\nPassword: $password\n";
