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
$driver = getenv('TSH_SMOKE_DRIVER');
$connection = ['driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true];
if ($driver !== false) {
    // Never use the ERP's regular database or accept an arbitrary host/database.
    $port = match ($driver) {
        'mysql' => 3306,
        'pgsql' => 5432,
        default => throw new RuntimeException('Unknown smoke driver'),
    };
    $suite = match (basename($_SERVER['SCRIPT_FILENAME'])) {
        'verify.php' => 'verify',
        'approval-access.php' => 'access',
        'BillingAndCorrectionTest.php' => 'billing',
        'SourceIntegrationSimulationTest.php' => 'source',
    };
    $connection = [
        'driver' => $driver, 'host' => $driver, 'port' => $port, 'database' => 'tsh_smoke_'.$suite,
        'username' => 'tsh_runner', 'password' => getenv('DB_PASSWORD'),
        'charset' => $driver === 'mysql' ? 'utf8mb4' : 'utf8', 'strict' => true,
    ];
}
config([
    'app.key' => 'base64:'.base64_encode(random_bytes(32)),
    'database.default' => 'tsh_test',
    'database.connections.tsh_test' => $connection,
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

$pdo = DB::connection()->getPdo();
$actual = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
$name = match ($actual) {
    'mysql' => DB::selectOne('select database() as db')->db,
    'pgsql' => DB::selectOne('select current_database() as db')->db,
    'sqlite' => DB::connection()->getDatabaseName(),
};
// MySQL lists tables in other accessible databases if the schema is omitted.
function currentTables(): array
{
    $schema = DB::getSchemaBuilder();
    return $schema->getTableListing($schema->getCurrentSchemaName(), false);
}

check($actual === $connection['driver'] && $name === $connection['database']
    && currentTables() === [], 'isolated test DB');
printf("PDO %s %s database=%s\n", $actual, $pdo->getAttribute(PDO::ATTR_SERVER_VERSION), $name);

function timesheetTables(): array
{
    return array_filter(currentTables(), fn ($name) => str_starts_with($name, 'tsh_'));
}

foreach (glob($root.'/database/migrations/*.php') as $file) {
    (require $file)->up();
}
$migrations = [];
foreach (glob(dirname(__DIR__).'/Database/Migrations/*.php') as $file) {
    $migration = require $file;
    $migration->up();
    $migrations[] = $migration;
}
check(count($migrations) === 11 && count(timesheetTables()) === 11, 'all module migrations up (11 files, 11 tables)');

function rollbackModule(): void
{
    global $migrations;
    foreach (array_reverse($migrations) as $migration) {
        $migration->down();
    }
    check(!timesheetTables() && DB::getSchemaBuilder()->hasTable('users'), 'all module migrations down (0 tsh_ tables, users retained)');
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
