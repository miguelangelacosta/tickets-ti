<?php
declare(strict_types=1);

namespace App\Config;

use PDO;
use PDOException;

use function App\Config\env;

final class Database
{
    private static ?PDO $instance = null;

    private function __construct() {}

    private function __clone() {}

    public static function getConnection(): PDO
    {
        if (self::$instance !== null) {
            return self::$instance;
        }

        $host     = env('DB_HOST', '127.0.0.1');
        $port     = env('DB_PORT', '3306');
        $dbname   = env('DB_NAME', 'tickets_ti');
        $user     = env('DB_USER', 'root');
        $pass     = env('DB_PASS', '');
        $dsn      = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $dbname);

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4",
        ];

        try {
            self::$instance = new PDO($dsn, $user, $pass, $options);
        } catch (PDOException $e) {
            error_log(sprintf('Error de conexión a BD: %s', $e->getMessage()));
            throw new RuntimeException('No se pudo conectar a la base de datos');
        }

        return self::$instance;
    }
}