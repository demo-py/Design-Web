<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Timesheets\Services\TimePolicy;
use Spatie\Permission\Models\Permission;

return static function (string $day = '2026-12-23', string $scope = 'C1'): array {
    $password = Str::random(24);
    $person = fn ($name, $secret) => User::create([
        'name' => $name, 'email' => Str::lower(Str::random(16)).'@example.test', 'password' => $secret,
    ]);
    $owner = $person('NV01', $password);
    $other = $person('NV02', Str::random(24));
    $access = Permission::findOrCreate('access Timesheets', 'web');
    $owner->givePermissionTo($access);
    $week = TimePolicy::week($day);
    $prior = TimePolicy::week(Illuminate\Support\Carbon::parse($day)->subWeek()->toDateString());
    foreach ([[$week, 'open'], [$prior, 'locked']] as [$range, $status]) {
        $id = DB::table('tsh_periods')->insertGetId([
            'company_ref' => $scope, 'starts_on' => $range['starts_on'], 'ends_on' => $range['ends_on'],
            'status' => $status,
        ]);
        if ($status === 'open') {
            $period = $id;
        }
    }
    foreach ([[$owner, 'P1', 'A'], [$owner, 'P2', 'B'], [$other, 'P2', 'C']] as [$user, $project, $task]) {
        DB::table('tsh_assignments')->insert([
            'company_ref' => $scope, 'user_id' => $user->id, 'task_ref' => $task,
            'project_ref' => $project, 'project_name' => $project === 'P1' ? 'Cửa hàng' : 'Nội bộ',
            'task_name' => ['A' => 'Thiết kế', 'B' => 'Họp nhóm', 'C' => 'Kiểm thử'][$task],
            'valid_from' => $prior['starts_on'],
            'valid_until' => Illuminate\Support\Carbon::parse($week['ends_on'])->addWeek()->toDateString(),
        ]);
    }

    return compact('owner', 'other', 'period', 'access', 'password');
};
