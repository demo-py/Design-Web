<?php
// Fixture for an isolated local ERP.Core database. Never populate real assignments here.
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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

$fixture = require __DIR__.'/fixtures/week.php';
$result = DB::transaction(fn () => $fixture(today()->toDateString(), 'demo-'.Str::random(12)));
echo "Local demo (current week)\nEmail: {$result['owner']->email}\nPassword: {$result['password']}\n";
