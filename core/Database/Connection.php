<?php

declare(strict_types=1);

namespace BFramework\Database;

use Closure;
use PDO;
use PDOException;
use RuntimeException;
use Throwable;

class Connection
{
    protected ?PDO $pdo = null;

    /**
     * @param array<string, mixed> $config
     */
    public function __construct(protected array $config = [])
    {
    }

    public function getDriver(): string
    {
        return (string) ($this->config['driver'] ?? 'mysql');
    }

    public function pdo(): PDO
    {
        if ($this->pdo !== null) {
            return $this->pdo;
        }

        $driver = $this->getDriver();
        $dsn = $this->buildDsn($driver);
        $username = (string) ($this->config['username'] ?? '');
        $password = (string) ($this->config['password'] ?? '');

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        try {
            $this->pdo = $driver === 'sqlite'
                ? new PDO($dsn, null, null, $options)
                : new PDO($dsn, $username, $password, $options);
        } catch (PDOException $e) {
            throw new RuntimeException("Database connection failed ({$driver}): " . $e->getMessage(), 0, $e);
        }

        return $this->pdo;
    }

    protected function buildDsn(string $driver): string
    {
        if ($driver === 'sqlite') {
            $database = (string) ($this->config['database'] ?? ':memory:');
            return "sqlite:{$database}";
        }

        $host = (string) ($this->config['host'] ?? '127.0.0.1');
        $port = (string) ($this->config['port'] ?? ($driver === 'pgsql' ? '5432' : '3306'));
        $database = (string) ($this->config['database'] ?? '');
        $charset = (string) ($this->config['charset'] ?? 'utf8mb4');

        if ($driver === 'pgsql') {
            return "pgsql:host={$host};port={$port};dbname={$database}";
        }

        return "mysql:host={$host};port={$port};dbname={$database};charset={$charset}";
    }

    public function table(string $table): QueryBuilder
    {
        return new QueryBuilder($this, $table);
    }

    /**
     * @param array<int, mixed> $bindings
     * @return array<int, array<string, mixed>>
     */
    public function select(string $sql, array $bindings = []): array
    {
        $stmt = $this->pdo()->prepare($sql);
        $stmt->execute($bindings);
        return $stmt->fetchAll();
    }

    /**
     * @param array<int, mixed> $bindings
     * @return array<string, mixed>|null
     */
    public function selectOne(string $sql, array $bindings = []): ?array
    {
        $stmt = $this->pdo()->prepare($sql);
        $stmt->execute($bindings);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * @param array<int, mixed> $bindings
     */
    public function insert(string $sql, array $bindings = []): bool
    {
        $stmt = $this->pdo()->prepare($sql);
        return $stmt->execute($bindings);
    }

    /**
     * @param array<int, mixed> $bindings
     */
    public function insertGetId(string $sql, array $bindings = []): string
    {
        $stmt = $this->pdo()->prepare($sql);
        $stmt->execute($bindings);
        return $this->pdo()->lastInsertId();
    }

    /**
     * @param array<int, mixed> $bindings
     */
    public function affectingStatement(string $sql, array $bindings = []): int
    {
        $stmt = $this->pdo()->prepare($sql);
        $stmt->execute($bindings);
        return $stmt->rowCount();
    }

    public function statement(string $sql): bool
    {
        return $this->pdo()->exec($sql) !== false;
    }

    public function transaction(Closure $callback): mixed
    {
        $pdo = $this->pdo();
        $pdo->beginTransaction();
        try {
            $result = $callback($this);
            $pdo->commit();
            return $result;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
