<?php
declare(strict_types=1);

namespace Redmine\Core;

use PDO;
use PDOStatement;

final class Database
{
    private static ?PDO $pdo = null;
    private static ?string $currentPath = null;

    public static function connect(?string $overridePath = null): PDO
    {
        $config = require REDMINE_ROOT . '/config/database.php';
        $dbPath = $overridePath ?? $config['database'];

        if (self::$pdo !== null && self::$currentPath === $dbPath) {
            return self::$pdo;
        }

        $dir = dirname($dbPath);
        if ($dbPath !== ':memory:' && !is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $pdo = new PDO('sqlite:' . $dbPath, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);

        foreach ($config['pragmas'] ?? [] as $pragma => $val) {
            $pdo->exec("PRAGMA {$pragma} = {$val}");
        }

        self::$pdo = $pdo;
        self::$currentPath = $dbPath;
        return self::$pdo;
    }

    public static function reset(): void
    {
        self::$pdo = null;
        self::$currentPath = null;
    }

    public static function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::connect()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public static function fetchAll(string $sql, array $params = []): array
    {
        return self::query($sql, $params)->fetchAll();
    }

    public static function fetchOne(string $sql, array $params = []): ?array
    {
        $row = self::query($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    public static function fetchValue(string $sql, array $params = []): mixed
    {
        $val = self::query($sql, $params)->fetchColumn();
        return $val === false ? null : $val;
    }

    public static function insert(string $table, array $data): int
    {
        $columns = array_keys($data);
        $placeholders = array_fill(0, count($columns), '?');
        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $table,
            implode(', ', $columns),
            implode(', ', $placeholders)
        );
        self::query($sql, array_values($data));
        return (int)self::connect()->lastInsertId();
    }

    public static function update(string $table, array $data, string $where, array $whereParams = []): int
    {
        $sets = [];
        foreach (array_keys($data) as $col) {
            $sets[] = "{$col} = ?";
        }
        $sql = sprintf('UPDATE %s SET %s WHERE %s', $table, implode(', ', $sets), $where);
        $stmt = self::query($sql, array_merge(array_values($data), $whereParams));
        return $stmt->rowCount();
    }

    public static function delete(string $table, string $where, array $whereParams = []): int
    {
        $sql = sprintf('DELETE FROM %s WHERE %s', $table, $where);
        return self::query($sql, $whereParams)->rowCount();
    }

    public static function transaction(callable $fn): mixed
    {
        $pdo = self::connect();
        $inTx = $pdo->inTransaction();
        if (!$inTx) {
            $pdo->beginTransaction();
        }
        try {
            $result = $fn($pdo);
            if (!$inTx) {
                $pdo->commit();
            }
            return $result;
        } catch (\Throwable $e) {
            if (!$inTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function sqliteVersion(): string
    {
        return (string)(self::fetchValue('SELECT sqlite_version()') ?? 'unknown');
    }

    public static function tableExists(string $table): bool
    {
        $val = self::fetchValue(
            "SELECT name FROM sqlite_master WHERE type='table' AND name = ?",
            [$table]
        );
        return $val !== null;
    }
}
