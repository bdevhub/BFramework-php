<?php

declare(strict_types=1);

namespace BFramework\Database\Schema;

use BFramework\Database\Connection;
use Closure;
use RuntimeException;

class Schema
{
    protected static ?Closure $connectionResolver = null;

    public static function setConnectionResolver(Closure $resolver): void
    {
        static::$connectionResolver = $resolver;
    }

    protected static function connection(): Connection
    {
        if (static::$connectionResolver === null) {
            throw new RuntimeException('Schema connection resolver has not been set.');
        }
        return (static::$connectionResolver)();
    }

    public static function create(string $table, Closure $callback): void
    {
        $blueprint = new Blueprint($table);
        $callback($blueprint);

        $connection = static::connection();
        $sql = $blueprint->toSql($connection->getDriver());
        $connection->statement($sql);
    }

    public static function dropIfExists(string $table): void
    {
        static::connection()->statement("DROP TABLE IF EXISTS `{$table}`");
    }

    public static function hasTable(string $table): bool
    {
        $connection = static::connection();
        if ($connection->getDriver() === 'sqlite') {
            $row = $connection->selectOne(
                "SELECT name FROM sqlite_master WHERE type = 'table' AND name = ?",
                [$table]
            );
            return $row !== null;
        }

        $row = $connection->selectOne('SHOW TABLES LIKE ?', [$table]);
        return $row !== null;
    }
}
