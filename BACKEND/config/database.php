<?php
/**
 * ROOTIFY - PDO Database Connection
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

final class Database
{
    private static ?PDO $instance = null;

    public static function getConnection(): PDO
    {
        if (self::$instance !== null) {
            try {
                self::$instance->query('SELECT 1');
                return self::$instance;
            } catch (PDOException $e) {
                self::$instance = null;
            }
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            DB_HOST,
            DB_PORT,
            DB_NAME
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_PERSISTENT         => true,
        ];

        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        try {
            // Reconnect cleanly without pooling if Apache holds a stale persistent socket after a MySQL restart
            $pdo->query('SELECT 1');
        } catch (PDOException $e) {
            $options[PDO::ATTR_PERSISTENT] = false;
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        }

        self::$instance = $pdo;
        return self::$instance;
    }
}
