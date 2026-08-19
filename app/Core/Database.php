<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $host = (string) Env::get('DB_HOST', '127.0.0.1');
        $port = (int) Env::get('DB_PORT', 3306);
        $db = (string) Env::get('DB_DATABASE', '');
        $user = (string) Env::get('DB_USERNAME', '');
        $pass = (string) Env::get('DB_PASSWORD', '');
        $charset = 'utf8mb4';

        if ($db === '' || $user === '') {
            throw new RuntimeException('Banco de dados ainda não configurado. Execute setup.php.');
        }

        $dsn = "mysql:host={$host};port={$port};dbname={$db};charset={$charset}";
        try {
            self::$pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_STRINGIFY_FETCHES => false,
                PDO::ATTR_TIMEOUT => 8,
            ]);
        } catch (PDOException $e) {
            throw new RuntimeException('Não foi possível conectar ao MySQL remoto.', 0, $e);
        }
        return self::$pdo;
    }

    public static function ping(): bool
    {
        try {
            return (bool) self::connection()->query('SELECT 1')->fetchColumn();
        } catch (\Throwable) {
            return false;
        }
    }
}
