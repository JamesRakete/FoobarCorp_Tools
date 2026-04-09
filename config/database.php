use PDO;
use PDOException;
use PDOStatement;
use RuntimeException;

<?php
declare(strict_types=1);

/**
 * Simple PDO database wrapper with configuration by environment variables.
 */

namespace FoobarCorpInternalTools\Config;


class Database
{
    /** @var array<string, PDO> */
    private static array $connections = [];

    /** @var array<string, array<string,mixed>> */
    private static array $configs = [];

    public static function loadConfig(array $configs): void
    {
        self::$configs = $configs;
    }

    public static function getConnection(string $name = 'default'): PDO
    {
        if (isset(self::$connections[$name])) {
            return self::$connections[$name];
        }

        $cfg = self::$configs[$name] ?? null;
        if (!is_array($cfg)) {
            throw new RuntimeException("Database configuration '{$name}' not found.");
        }

        $dsn = $cfg['dsn'] ?? '';
        $user = $cfg['user'] ?? null;
        $pass = $cfg['password'] ?? null;
        $options = $cfg['options'] ?? [];

        $defaultOptions = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        $options = $options + $defaultOptions;

        try {
            $pdo = new PDO($dsn, $user, $pass, $options);
            self::$connections[$name] = $pdo;
            return $pdo;
        } catch (PDOException $e) {
            throw new RuntimeException('Database connection failed: ' . $e->getMessage(), 0, $e);
        }
    }

    public static function fetchAll(string $sql, array $params = [], string $connection = 'default'): array
    {
        $stmt = self::executeStatement($sql, $params, $connection);
        return $stmt->fetchAll();
    }

    public static function fetch(string $sql, array $params = [], string $connection = 'default'): ?array
    {
        $stmt = self::executeStatement($sql, $params, $connection);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function execute(string $sql, array $params = [], string $connection = 'default'): int
    {
        $stmt = self::executeStatement($sql, $params, $connection);
        return $stmt->rowCount();
    }

    private static function executeStatement(string $sql, array $params, string $connection): PDOStatement
    {
        $pdo = self::getConnection($connection);
        $stmt = $pdo->prepare($sql);
        foreach ($params as $key => $value) {
            // bind by name or position
            if (is_int($key)) {
                $stmt->bindValue($key + 1, $value);
            } else {
                $stmt->bindValue(is_string($key) && str_starts_with($key, ':') ? $key : ':' . $key, $value);
            }
        }
        $stmt->execute();
        return $stmt;
    }

    public static function beginTransaction(string $connection = 'default'): bool
    {
        return self::getConnection($connection)->beginTransaction();
    }

    public static function commit(string $connection = 'default'): bool
    {
        return self::getConnection($connection)->commit();
    }

    public static function rollBack(string $connection = 'default'): bool
    {
        return self::getConnection($connection)->rollBack();
    }
}

/**
 * Default configuration loader.
 * It reads common env vars but can be overridden by calling Database::loadConfig([...]) early in boot.
 */
Database::loadConfig([
    'default' => [
        'dsn' => getenv('DB_DSN') ?: 'mysql:host=127.0.0.1;port=3306;dbname=app;charset=utf8mb4',
        'user' => getenv('DB_USER') ?: 'app_user',
        'password' => getenv('DB_PASSWORD') ?: 'secret',
        'options' => [
            // Example: persistent connection if desired
            // PDO::ATTR_PERSISTENT => true,
        ],
    ],
]);

// Optional helper for quick use in procedural code:
// $pdo = \FoobarCorpInternalTools\Config\Database::getConnection();