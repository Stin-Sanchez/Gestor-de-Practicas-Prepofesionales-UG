<?php
declare(strict_types=1);
namespace App\Core;

final class Database
{
    private static ?\PDO $pdo = null;

    public static function pdo(): \PDO
    {
        return self::$pdo ??= new \PDO(
            sprintf('pgsql:host=%s;dbname=%s', getenv('DB_HOST') ?: 'db', getenv('DB_NAME')),
            getenv('DB_USER'),
            getenv('DB_PASS'),
            [
                \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                \PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    }
}
