<?php

declare(strict_types=1);

namespace BFramework\Database;

use BFramework\Exceptions\HttpException;
use Closure;
use JsonSerializable;
use RuntimeException;

abstract class Model implements JsonSerializable
{
    protected static ?Closure $connectionResolver = null;

    protected string $table = '';

    protected string $primaryKey = 'id';

    /** @var string[] */
    protected array $fillable = [];

    /** @var string[] */
    protected array $hidden = [];

    protected bool $timestamps = true;

    /** @var array<string, mixed> */
    protected array $attributes = [];

    protected bool $exists = false;

    /**
     * @param array<string, mixed> $attributes
     */
    public function __construct(array $attributes = [], bool $exists = false)
    {
        $this->exists = $exists;
        if ($exists) {
            $this->attributes = $attributes;
        } else {
            $this->fill($attributes);
        }
    }

    public static function setConnectionResolver(Closure $resolver): void
    {
        static::$connectionResolver = $resolver;
    }

    public static function getConnection(): Connection
    {
        if (static::$connectionResolver === null) {
            throw new RuntimeException('Database connection resolver has not been set.');
        }
        return (static::$connectionResolver)();
    }

    public function getTable(): string
    {
        if ($this->table !== '') {
            return $this->table;
        }

        $shortName = (new \ReflectionClass($this))->getShortName();
        $snake = strtolower((string) preg_replace('/(?<!^)[A-Z]/', '_$0', $shortName));
        return str_ends_with($snake, 's') ? $snake : $snake . 's';
    }

    public function getPrimaryKey(): string
    {
        return $this->primaryKey;
    }

    public static function query(): QueryBuilder
    {
        $instance = new static();
        return static::getConnection()->table($instance->getTable());
    }

    /**
     * @return static[]
     */
    public static function all(): array
    {
        return static::hydrate(static::query()->get());
    }

    public static function find(int|string $id): ?static
    {
        $instance = new static();
        $row = static::query()->find($id, $instance->getPrimaryKey());
        return $row === null ? null : new static($row, true);
    }

    public static function findOrFail(int|string $id): static
    {
        $model = static::find($id);
        if ($model === null) {
            throw new HttpException(404, static::class . " [{$id}] not found.");
        }
        return $model;
    }

    public static function where(string $column, mixed $operatorOrValue, mixed $value = null): QueryBuilder
    {
        if (func_num_args() === 2) {
            return static::query()->where($column, '=', $operatorOrValue);
        }
        return static::query()->where($column, $operatorOrValue, $value);
    }

    public static function firstWhere(string $column, mixed $value): ?static
    {
        $row = static::query()->where($column, '=', $value)->first();
        return $row === null ? null : new static($row, true);
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public static function create(array $attributes): static
    {
        $model = new static($attributes);
        $model->save();
        return $model;
    }

    public static function count(): int
    {
        return static::query()->count();
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @return static[]
     */
    public static function hydrate(array $rows): array
    {
        return array_map(fn (array $row) => new static($row, true), $rows);
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public function fill(array $attributes): static
    {
        foreach ($attributes as $key => $value) {
            if (empty($this->fillable) || in_array($key, $this->fillable, true)) {
                $this->attributes[$key] = $value;
            }
        }
        return $this;
    }

    public function save(): bool
    {
        $now = date('Y-m-d H:i:s');

        if ($this->exists) {
            if ($this->timestamps) {
                $this->attributes['updated_at'] = $now;
            }
            $data = $this->attributes;
            $id = $data[$this->primaryKey] ?? null;
            unset($data[$this->primaryKey]);

            static::query()->where($this->primaryKey, '=', $id)->update($data);
            return true;
        }

        if ($this->timestamps) {
            $this->attributes['created_at'] ??= $now;
            $this->attributes['updated_at'] ??= $now;
        }

        $id = static::query()->insertGetId($this->attributes);
        if (!isset($this->attributes[$this->primaryKey]) && $id !== '0' && $id !== '') {
            $this->attributes[$this->primaryKey] = ctype_digit($id) ? (int) $id : $id;
        }

        $this->exists = true;
        return true;
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public function update(array $attributes): bool
    {
        $this->fill($attributes);
        return $this->save();
    }

    public function delete(): bool
    {
        if (!$this->exists) {
            return false;
        }
        $id = $this->attributes[$this->primaryKey] ?? null;
        static::query()->where($this->primaryKey, '=', $id)->delete();
        $this->exists = false;
        return true;
    }

    /**
     * One-to-many relationship helper.
     *
     * @template T of Model
     * @param class-string<T> $relatedClass
     * @return T[]
     */
    protected function hasMany(string $relatedClass, ?string $foreignKey = null, ?string $localKey = null): array
    {
        $localKey ??= $this->primaryKey;
        $short = strtolower((new \ReflectionClass($this))->getShortName());
        $foreignKey ??= "{$short}_id";

        $rows = $relatedClass::query()->where($foreignKey, '=', $this->attributes[$localKey] ?? null)->get();
        return $relatedClass::hydrate($rows);
    }

    /**
     * Inverse one-to-many relationship helper.
     *
     * @template T of Model
     * @param class-string<T> $relatedClass
     * @return T|null
     */
    protected function belongsTo(string $relatedClass, ?string $foreignKey = null, ?string $ownerKey = null): ?Model
    {
        $related = new $relatedClass();
        $ownerKey ??= $related->getPrimaryKey();
        $short = strtolower((new \ReflectionClass($related))->getShortName());
        $foreignKey ??= "{$short}_id";

        $value = $this->attributes[$foreignKey] ?? null;
        if ($value === null) {
            return null;
        }

        $row = $relatedClass::query()->where($ownerKey, '=', $value)->first();
        return $row === null ? null : new $relatedClass($row, true);
    }

    public function __get(string $key): mixed
    {
        return $this->attributes[$key] ?? null;
    }

    public function __set(string $key, mixed $value): void
    {
        $this->attributes[$key] = $value;
    }

    public function __isset(string $key): bool
    {
        return isset($this->attributes[$key]);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $data = $this->attributes;
        foreach ($this->hidden as $hiddenKey) {
            unset($data[$hiddenKey]);
        }
        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
