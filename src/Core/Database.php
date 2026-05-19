<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    private static ?PDO $instance = null;
    private static array $config = [];
    private static ?string $lastError = null;

    public static function configure(array $cfg): void
    {
        self::$config = $cfg;
    }

    public static function connect(array $cfg): PDO
    {
        self::$config = $cfg;
        return self::pdo();
    }

    public static function pdo(): PDO
    {
        if (self::$instance !== null) return self::$instance;
        if (empty(self::$config)) {
            throw new RuntimeException('Database not configured. Call Database::configure() first.');
        }

        $cfg = self::$config;
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $cfg['host'], $cfg['port'], $cfg['database'], $cfg['charset']
        );

        try {
            self::$instance = new PDO($dsn, $cfg['username'], $cfg['password'], $cfg['options']);
        } catch (PDOException $e) {
            self::$lastError = $e->getMessage();
            Logger::critical('db.connect_fail', [
                'sql_state' => $e->getCode(),
                'msg'       => $e->getMessage(),
            ]);
            throw new RuntimeException('Database connection failed', 0, $e);
        }
        return self::$instance;
    }

    public static function tryPdo(): ?PDO
    {
        try { return self::pdo(); }
        catch (\Throwable) { return null; }
    }

    public static function lastError(): ?string
    {
        return self::$lastError;
    }

    public static function transaction(callable $fn): mixed
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $result = $fn($pdo);
            $pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }
}
