<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

final class Database
{
    private PDO $pdo;

    public function __construct(?string $databasePath = null)
    {
        $databasePath ??= (string) env_value('DB_DATABASE', 'storage/database.sqlite');
        if (!str_contains($databasePath, ':') && !preg_match('/^[A-Za-z]:[\/\\\\]/', $databasePath)) {
            $databasePath = base_path($databasePath);
        }

        $directory = dirname($databasePath);
        if (!is_dir($directory)) {
            mkdir($directory, 0777, true);
        }

        $this->pdo = new PDO('sqlite:' . $databasePath);
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $this->pdo->exec('PRAGMA foreign_keys = ON');
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }
}

