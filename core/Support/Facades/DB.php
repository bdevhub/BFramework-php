<?php

declare(strict_types=1);

namespace BFramework\Support\Facades;

/**
 * @method static \BFramework\Database\QueryBuilder table(string $table)
 * @method static array select(string $sql, array $bindings = [])
 * @method static array|null selectOne(string $sql, array $bindings = [])
 * @method static bool insert(string $sql, array $bindings = [])
 * @method static string insertGetId(string $sql, array $bindings = [])
 * @method static int affectingStatement(string $sql, array $bindings = [])
 * @method static bool statement(string $sql)
 * @method static mixed transaction(\Closure $callback)
 */
class DB extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'db';
    }
}
