<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap/bootstrap.php';

$databasePath = (string) env_value('DB_DATABASE', 'storage/database.sqlite');
if (!str_contains($databasePath, ':') && !preg_match('/^[A-Za-z]:[\/\\\\]/', $databasePath)) {
    $databasePath = base_path($databasePath);
}

if (in_array('--fresh', $argv, true) && is_file($databasePath)) {
    unlink($databasePath);
}

$database = new App\Core\Database($databasePath);
$pdo = $database->pdo();

foreach (glob(base_path('database/migrations/*.sql')) as $migration) {
    $pdo->exec((string) file_get_contents($migration));
    echo 'Migrated: ' . basename($migration) . PHP_EOL;
}

if (in_array('--seed', $argv, true)) {
    $seed = require base_path('database/seeders/seed.php');
    $seed($pdo);
    echo 'Seeded: demo data' . PHP_EOL;
}

echo 'Database ready: ' . $databasePath . PHP_EOL;
