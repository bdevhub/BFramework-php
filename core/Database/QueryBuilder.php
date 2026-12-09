<?php

declare(strict_types=1);

namespace BFramework\Database;

use InvalidArgumentException;

class QueryBuilder
{
    /** @var string[] */
    protected array $columns = ['*'];

    /** @var array<int, array{type: string, table: string, first: string, operator: string, second: string}> */
    protected array $joins = [];

    /** @var array<int, array<string, mixed>> */
    protected array $wheres = [];

    /** @var array<int, array{column: string, direction: string}> */
    protected array $orders = [];

    protected ?int $limit = null;

    protected ?int $offset = null;

    /** @var array<int, mixed> */
    protected array $bindings = [];

    public function __construct(
        protected Connection $connection,
        protected string $table
    ) {
    }

    /**
     * @param string|string[] $columns
     */
    public function select(string|array $columns = ['*']): static
    {
        $this->columns = is_array($columns) ? $columns : func_get_args();
        return $this;
    }

    public function join(string $table, string $first, string $operator, string $second, string $type = 'INNER'): static
    {
        $this->joins[] = compact('type', 'table', 'first', 'operator', 'second');
        return $this;
    }

    public function leftJoin(string $table, string $first, string $operator, string $second): static
    {
        return $this->join($table, $first, $operator, $second, 'LEFT');
    }

    public function where(string $column, mixed $operatorOrValue, mixed $value = null, string $boolean = 'AND'): static
    {
        if (func_num_args() === 2) {
            $value = $operatorOrValue;
            $operator = '=';
        } else {
            $operator = (string) $operatorOrValue;
        }

        $this->wheres[] = [
            'type' => 'basic',
            'column' => $column,
            'operator' => $operator,
            'value' => $value,
            'boolean' => $boolean,
        ];
        $this->bindings[] = $value;

        return $this;
    }

    public function orWhere(string $column, mixed $operatorOrValue, mixed $value = null): static
    {
        if (func_num_args() === 2) {
            return $this->where($column, '=', $operatorOrValue, 'OR');
        }
        return $this->where($column, $operatorOrValue, $value, 'OR');
    }

    /**
     * @param array<int, mixed> $values
     */
    public function whereIn(string $column, array $values, string $boolean = 'AND'): static
    {
        $this->wheres[] = [
            'type' => 'in',
            'column' => $column,
            'values' => array_values($values),
            'boolean' => $boolean,
        ];

        foreach ($values as $v) {
            $this->bindings[] = $v;
        }

        return $this;
    }

    public function whereNull(string $column, string $boolean = 'AND', bool $not = false): static
    {
        $this->wheres[] = [
            'type' => $not ? 'not_null' : 'null',
            'column' => $column,
            'boolean' => $boolean,
        ];
        return $this;
    }

    public function whereNotNull(string $column, string $boolean = 'AND'): static
    {
        return $this->whereNull($column, $boolean, true);
    }

    public function orderBy(string $column, string $direction = 'ASC'): static
    {
        $dir = strtoupper($direction);
        if (!in_array($dir, ['ASC', 'DESC'], true)) {
            throw new InvalidArgumentException("Invalid order direction [{$direction}].");
        }
        $this->orders[] = ['column' => $column, 'direction' => $dir];
        return $this;
    }

    public function latest(string $column = 'created_at'): static
    {
        return $this->orderBy($column, 'DESC');
    }

    public function limit(int $limit): static
    {
        $this->limit = max(0, $limit);
        return $this;
    }

    public function offset(int $offset): static
    {
        $this->offset = max(0, $offset);
        return $this;
    }

    public function toSql(): string
    {
        $sql = 'SELECT ' . implode(', ', $this->columns) . ' FROM ' . $this->table;

        foreach ($this->joins as $join) {
            $sql .= " {$join['type']} JOIN {$join['table']} ON {$join['first']} {$join['operator']} {$join['second']}";
        }

        $whereSql = $this->compileWheres();
        if ($whereSql !== '') {
            $sql .= ' ' . $whereSql;
        }

        if (!empty($this->orders)) {
            $parts = array_map(fn (array $o) => "{$o['column']} {$o['direction']}", $this->orders);
            $sql .= ' ORDER BY ' . implode(', ', $parts);
        }

        if ($this->limit !== null) {
            $sql .= ' LIMIT ' . $this->limit;
        }

        if ($this->offset !== null) {
            $sql .= ' OFFSET ' . $this->offset;
        }

        return $sql;
    }

    /**
     * @return array<int, mixed>
     */
    public function getBindings(): array
    {
        return $this->bindings;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function get(): array
    {
        return $this->connection->select($this->toSql(), $this->bindings);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function first(): ?array
    {
        $clone = clone $this;
        $clone->limit(1);
        return $this->connection->selectOne($clone->toSql(), $clone->getBindings());
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int|string $id, string $primaryKey = 'id'): ?array
    {
        return $this->where($primaryKey, '=', $id)->first();
    }

    public function count(string $column = '*'): int
    {
        $clone = clone $this;
        $clone->columns = ["COUNT({$column}) AS aggregate"];
        $clone->orders = [];
        $clone->limit = null;
        $clone->offset = null;

        $row = $this->connection->selectOne($clone->toSql(), $clone->getBindings());
        return (int) ($row['aggregate'] ?? 0);
    }

    public function exists(): bool
    {
        return $this->count() > 0;
    }

    /**
     * @return array{data: array<int, array<string, mixed>>, total: int, per_page: int, current_page: int, last_page: int}
     */
    public function paginate(int $perPage = 15, int $page = 1): array
    {
        $page = max(1, $page);
        $total = $this->count();
        $data = (clone $this)->limit($perPage)->offset(($page - 1) * $perPage)->get();

        return [
            'data' => $data,
            'total' => $total,
            'per_page' => $perPage,
            'current_page' => $page,
            'last_page' => max(1, (int) ceil($total / $perPage)),
        ];
    }

    /**
     * @param array<string, mixed> $values
     */
    public function insert(array $values): bool
    {
        [$sql, $bindings] = $this->compileInsert($values);
        return $this->connection->insert($sql, $bindings);
    }

    /**
     * @param array<string, mixed> $values
     */
    public function insertGetId(array $values): string
    {
        [$sql, $bindings] = $this->compileInsert($values);
        return $this->connection->insertGetId($sql, $bindings);
    }

    /**
     * @param array<string, mixed> $values
     * @return array{0: string, 1: array<int, mixed>}
     */
    public function compileInsert(array $values): array
    {
        $columns = array_keys($values);
        $placeholders = implode(', ', array_fill(0, count($columns), '?'));
        $sql = "INSERT INTO {$this->table} (" . implode(', ', $columns) . ") VALUES ({$placeholders})";
        return [$sql, array_values($values)];
    }

    /**
     * @param array<string, mixed> $values
     */
    public function update(array $values): int
    {
        [$sql, $bindings] = $this->compileUpdate($values);
        return $this->connection->affectingStatement($sql, $bindings);
    }

    /**
     * @param array<string, mixed> $values
     * @return array{0: string, 1: array<int, mixed>}
     */
    public function compileUpdate(array $values): array
    {
        $sets = [];
        $bindings = [];
        foreach ($values as $column => $val) {
            $sets[] = "{$column} = ?";
            $bindings[] = $val;
        }

        $sql = "UPDATE {$this->table} SET " . implode(', ', $sets);
        $whereSql = $this->compileWheres();
        if ($whereSql !== '') {
            $sql .= ' ' . $whereSql;
        }

        return [$sql, array_merge($bindings, $this->bindings)];
    }

    public function delete(): int
    {
        $sql = $this->compileDelete();
        return $this->connection->affectingStatement($sql, $this->bindings);
    }

    public function compileDelete(): string
    {
        $sql = "DELETE FROM {$this->table}";
        $whereSql = $this->compileWheres();
        if ($whereSql !== '') {
            $sql .= ' ' . $whereSql;
        }
        return $sql;
    }

    protected function compileWheres(): string
    {
        if (empty($this->wheres)) {
            return '';
        }

        $parts = [];
        foreach ($this->wheres as $index => $where) {
            $prefix = $index === 0 ? '' : $where['boolean'] . ' ';

            $clause = match ($where['type']) {
                'basic' => "{$where['column']} {$where['operator']} ?",
                'in' => empty($where['values'])
                    ? '1 = 0'
                    : "{$where['column']} IN (" . implode(', ', array_fill(0, count($where['values']), '?')) . ')',
                'null' => "{$where['column']} IS NULL",
                'not_null' => "{$where['column']} IS NOT NULL",
                default => '',
            };

            if ($clause !== '') {
                $parts[] = $prefix . $clause;
            }
        }

        return 'WHERE ' . implode(' ', $parts);
    }
}
