<?php

use Illuminate\Container\Container;
use Illuminate\Database\MySqlConnection;
use Illuminate\Database\PostgresConnection;
use Illuminate\Database\SqlServerConnection;
use Illuminate\Support\Facades\Facade;

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__, 3).'/vendor/autoload.php';
// The Laravel grammar normally asks PDO for the server family when compiling dates.
final class OfflineMySql extends MySqlConnection
{
    public function getServerVersion(): string
    {
        return '8.0.36';
    }

    public function isMaria(): bool
    {
        return false;
    }
}

$drivers = ['mysql' => OfflineMySql::class, 'pgsql' => PostgresConnection::class, 'sqlsrv' => SqlServerConnection::class];
$driver = $argv[1] ?? '';
if (!isset($drivers[$driver])) {
    throw new InvalidArgumentException('Use mysql, pgsql or sqlsrv');
}
$app = new Container();
Facade::setFacadeApplication($app);
$db = new $drivers[$driver](fn () => throw new RuntimeException('Offline only'), 'schema_check', '', ['driver' => $driver]);
$app->instance('db.schema', $db->getSchemaBuilder());
$queries = $db->pretend(function () {
    $steps = [];
    foreach (glob(dirname(__DIR__).'/Database/Migrations/*.php') as $file) {
        $step = require $file;
        $step->up();
        $steps[] = $step;
    }
    foreach (array_reverse($steps) as $step) {
        $step->down();
    }
});
$sql = implode(";\n", array_column($queries, 'query')).";\n";
if (preg_match_all('/\bcreate table\b/i', $sql) !== 10 || preg_match_all('/\bdrop table\b/i', $sql) !== 10
    || preg_match('/\benum\s*\(/i', $sql)) {
    throw new RuntimeException('Unexpected DDL');
}
echo $sql;
