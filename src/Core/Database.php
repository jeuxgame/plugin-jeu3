<?php

namespace Core;

use PDO;
use PDOException;

class Database
{
    private static ?PDO $connection = null;

    public static function init(array $config): void
    {
        if (self::$connection !== null) {
            return;
        }

        try {

            $host     = $config['host'] ?? '127.0.0.1';
            $dbname   = $config['dbname'] ?? '';
            $user     = $config['user'] ?? '';
            $password = $config['password'] ?? ($config['pass'] ?? '');

            $charset  = $config['charset'] ?? 'utf8mb4';

            $dsn = "mysql:host={$host};dbname={$dbname};charset={$charset}";

            self::$connection = new PDO($dsn, $user, $password, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);

        } catch (PDOException $e) {
            throw new \RuntimeException(
                'Database connection failed: ' . $e->getMessage()
            );
        }
    }

    public static function getConnection(): PDO
    {
        if (self::$connection === null) {
            throw new \RuntimeException('Database not initialized');
        }

        return self::$connection;
    }
}