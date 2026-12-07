<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

// Creates a unique disposable schema on the configured MySQL server. Never uses business data.
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$connection = DB::connection();
if (! in_array($connection->getDriverName(), ['mysql', 'mariadb'], true)) {
    throw new RuntimeException('This check requires the configured MySQL server.');
}
$settings = $connection->getConfig();
$schema = 'codex_business_'.bin2hex(random_bytes(6)).'_test';
if (! preg_match('/^codex_business_[a-f0-9]{12}_test$/D', $schema) || $schema === $connection->getDatabaseName()) {
    throw new RuntimeException('Invalid isolated test schema.');
}
$pdo = $connection->getPdo();
$pdo->exec('CREATE DATABASE `'.$schema.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
try {
    $environment = array_merge(getenv(), [
        'APP_ENV' => 'testing', 'APP_URL' => 'http://localhost', 'DB_CONNECTION' => 'mysql', 'EXPECTED_DB_DRIVER' => 'mysql',
        'DB_HOST' => (string) $settings['host'], 'DB_PORT' => (string) $settings['port'],
        'DB_DATABASE' => $schema, 'DB_USERNAME' => (string) $settings['username'], 'DB_PASSWORD' => (string) $settings['password'], 'DB_URL' => '',
    ]);
    $process = proc_open([PHP_BINARY, 'vendor/phpunit/phpunit/phpunit', '--filter', 'BusinessCostsTest|CommercialWorkflowTest|PosTest|CatalogAndExportsTest'],
        [0 => ['pipe', 'r'], 1 => STDOUT, 2 => STDERR], $pipes, dirname(__DIR__), $environment);
    if (! is_resource($process)) {
        throw new RuntimeException('Cannot start isolated tests.');
    }
    fclose($pipes[0]);
    $status = proc_close($process);
} finally {
    // Only the schema created by this invocation can reach this cleanup.
    $pdo->exec('DROP DATABASE `'.$schema.'`');
}
exit($status);
