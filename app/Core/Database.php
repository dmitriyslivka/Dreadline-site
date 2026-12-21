<?php

declare(strict_types=1);

namespace Broken\Core;

use PDO;
use RuntimeException;

final class Database
{
    private static ?PDO $connection = null;
    private static bool $failed = false;

    public static function connection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }
        if (self::$failed) {
            throw new RuntimeException('Database connection is unavailable.');
        }

        try {
            $host = (string) Config::get('database.host', 'localhost');
            $port = (int) Config::get('database.port', 3306);
            $name = (string) Config::get('database.name', '');
            if ($name === '') {
                throw new RuntimeException('Database name is not configured.');
            }

            self::$connection = new PDO(
                "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
                (string) Config::get('database.user', ''),
                (string) Config::get('database.password', ''),
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::ATTR_TIMEOUT => 3,
                ],
            );

            return self::$connection;
        } catch (\Throwable $exception) {
            self::$failed = true;
            Logger::error('database.connection', ['message' => $exception->getMessage()]);
            throw new RuntimeException('Database connection is unavailable.', 0, $exception);
        }
    }

    public static function available(): bool
    {
        try {
            self::connection()->query('SELECT 1');
            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /** @param array<string, mixed> $params @return array<string, mixed>|null */
    public static function one(string $sql, array $params = []): ?array
    {
        $statement = self::connection()->prepare($sql);
        $statement->execute($params);
        $result = $statement->fetch();
        return is_array($result) ? $result : null;
    }

    /** @param array<string, mixed> $params @return list<array<string, mixed>> */
    public static function all(string $sql, array $params = []): array
    {
        $statement = self::connection()->prepare($sql);
        $statement->execute($params);
        return $statement->fetchAll() ?: [];
    }

    /** @param array<string, mixed> $params */
    public static function execute(string $sql, array $params = []): int
    {
        $statement = self::connection()->prepare($sql);
        $statement->execute($params);
        return $statement->rowCount();
    }

    public static function lastInsertId(): int
    {
        return (int) self::connection()->lastInsertId();
    }

    /**
     * Runs a callback inside a transaction and returns its result. The
     * transaction rolls back and the exception rethrows on any failure.
     *
     * @template T
     * @param callable():T $callback
     * @return T
     */
    public static function transaction(callable $callback): mixed
    {
        $connection = self::connection();
        $connection->beginTransaction();
        try {
            $result = $callback();
            $connection->commit();
            return $result;
        } catch (\Throwable $exception) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            throw $exception;
        }
    }
}
