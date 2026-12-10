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
            $cfgPath = dirname(__DIR__, 2) . '/config/config.php';
            if (!is_file($cfgPath)) {
                $cfgPath = dirname(__DIR__, 2) . '/config/config.example.php';
            }
            $config = require $cfgPath;
            $db = $config['db'];

            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $db['host'],
                $db['port'],
                $db['name'],
                $db['charset']
            );

            try {
                self::$instance = new PDO($dsn, $db['user'], $db['pass'], [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]);
            } catch (PDOException $e) {
                http_response_code(500);
                die('Database connection failed. Please verify config/config.php and ensure MySQL is running.');
            }
        }

        return self::$instance;
    }
}
