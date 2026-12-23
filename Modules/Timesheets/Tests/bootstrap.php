<?php
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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

check(DB::connection()->getDatabaseName() === ':memory:', 'isolated test DB');
foreach (glob($root.'/database/migrations/*.php') as $file) {
    (require $file)->up();
}
$migrations = [];
foreach (glob(dirname(__DIR__).'/Database/Migrations/*.php') as $file) {
    $migration = require $file;
    $migration->up();
    $migrations[] = $migration;
}
check(count($migrations) === 7 && count(array_filter(DB::getSchemaBuilder()->getTableListing('main', false), fn ($name) => str_starts_with($name, 'tsh_'))) === 10, 'all module migrations up');

function rollbackModule(): void
{
    global $migrations;
    foreach (array_reverse($migrations) as $migration) {
        $migration->down();
    }
    check(!array_filter(DB::getSchemaBuilder()->getTableListing('main', false),
        fn ($name) => str_starts_with($name, 'tsh_')), 'all module migrations down');
}

function checkUnique(string $table, array $row): void
{
    try {
        DB::table($table)->insert($row);
    } catch (Illuminate\Database\UniqueConstraintViolationException) {
        check(true, 'duplicate blocked in '.$table);
        return;
    }
    check(false, 'expected unique constraint in '.$table);
}

$fixture = require __DIR__.'/fixtures/week.php';
['owner' => $owner, 'other' => $other, 'access' => $permission, 'period' => $period] = $fixture();
