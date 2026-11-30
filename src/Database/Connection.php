<?php

declare(strict_types=1);

namespace App\Database;

use App\Config;
use PDO;

final class Connection
{
    public static function create(bool $selectDatabase = true): PDO
    {
        $database = Config::get('DB_DATABASE', 'visible_one');
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $database)) {
            throw new \RuntimeException('Invalid database name.');
        }
        $dsn =
            'mysql:host=' .
            Config::get('DB_HOST', '127.0.0.1') .
            ';port=' .
            Config::get('DB_PORT', '3306') .
            ';charset=utf8mb4';
        if ($selectDatabase) {
            $dsn .= ';dbname=' . $database;
        }
        $connection = new PDO(
            $dsn,
            Config::get('DB_USERNAME', 'root'),
            Config::get('DB_PASSWORD'),
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ],
        );
        $connection->exec("SET time_zone = '+00:00'");

        return $connection;
    }
}
