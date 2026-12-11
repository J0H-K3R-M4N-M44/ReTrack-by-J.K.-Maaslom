<?php

namespace App\Core;

use PDO;
use PDOException;

/**
 * Singleton PDO Database Connection
 * All queries across the application use PDO prepared statements only.
 */
class Database
{
    private static ?PDO $instance = null;

    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $db = (array) Helpers::config('db', []);

            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $db['host'] ?? '127.0.0.1',
                (int) ($db['port'] ?? 3306),
                $db['name'] ?? 'repairtrack',
                $db['charset'] ?? 'utf8mb4'
            );

            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];

            if (!empty($db['ssl'])) {
                $caPath = trim((string) ($db['ssl_ca'] ?? ''));
                if ($caPath !== '' && is_file($caPath)) {
                    $options[PDO::MYSQL_ATTR_SSL_CA] = $caPath;
                    $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
                } else {
                    $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
                }
            }

            try {
                self::$instance = new PDO($dsn, (string) ($db['user'] ?? 'root'), (string) ($db['pass'] ?? ''), $options);
            } catch (PDOException $e) {
                http_response_code(500);
                die('Database connection failed. Please verify database configuration and ensure MySQL is running.');
            }
        }

        return self::$instance;
    }
}
