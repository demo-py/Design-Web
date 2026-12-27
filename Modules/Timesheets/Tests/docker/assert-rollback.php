<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

if (PHP_SAPI !== 'cli' || !in_array($argv[1] ?? '', ['before', 'after'], true)) {
    exit(1);
}

$root = dirname(__DIR__, 4);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$driver = DB::connection()->getDriverName();
if (!app()->environment('local') || !in_array($driver, ['mysql', 'pgsql'], true)
    || DB::connection()->getDatabaseName() !== 'tsh_smoke_app'
    || config('database.connections.'.config('database.default').'.host') !== $driver) {
    throw new RuntimeException('Rollback assertions require the isolated smoke database.');
}
$database = $driver === 'mysql' ? DB::selectOne('select database() as db')->db
    : DB::selectOne('select current_database() as db')->db;
if ($database !== 'tsh_smoke_app') {
    throw new RuntimeException('Unexpected database.');
}

$schema = DB::getSchemaBuilder();
$tables = $schema->getTableListing($schema->getCurrentSchemaName(), false);
sort($tables);
$moduleTables = array_values(array_filter($tables, fn ($name) => str_starts_with($name, 'tsh_')));
$coreTables = array_values(array_diff($tables, $moduleTables));
$files = glob($root.'/Modules/Timesheets/Database/Migrations/*.php');
$names = array_map(fn ($file) => basename($file, '.php'), $files);
$records = DB::table('migrations')->orderBy('migration')->get(['migration', 'batch'])->all();
$moduleRecords = array_values(array_filter($records, fn ($row) => in_array($row->migration, $names, true)));
$coreRecords = array_values(array_filter($records, fn ($row) => !in_array($row->migration, $names, true)));
$snapshot = sys_get_temp_dir().'/timesheets-smoke-rollback-'.$driver.'.json';

if (!in_array('users', $coreTables, true) || !$names) {
    throw new RuntimeException('Core users table or module migrations missing.');
}
if ($argv[1] === 'before') {
    if (count($moduleTables) !== count($names) || count($moduleRecords) !== count($names)) {
        throw new RuntimeException('Not all Timesheets tables and migrations are present before rollback.');
    }
    $data = json_encode([$coreTables, $coreRecords], JSON_THROW_ON_ERROR);
    if (file_put_contents($snapshot, $data) === false) {
        throw new RuntimeException('Cannot save core migration snapshot.');
    }
    echo "OK $driver: ".count($names)." Timesheets migrations installed\n";
} else {
    if ($moduleTables || $moduleRecords || !is_file($snapshot)
        || file_get_contents($snapshot) !== json_encode([$coreTables, $coreRecords], JSON_THROW_ON_ERROR)) {
        throw new RuntimeException('Rollback left Timesheets objects or changed core tables/migrations.');
    }
    unlink($snapshot);
    echo "OK $driver: Timesheets rolled back; core tables and migrations unchanged\n";
}
