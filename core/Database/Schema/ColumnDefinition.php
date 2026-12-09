<?php

declare(strict_types=1);

namespace BFramework\Database\Schema;

class ColumnDefinition
{
    public bool $nullable = false;
    public bool $unique = false;
    public bool $primary = false;
    public bool $autoIncrement = false;
    public bool $unsigned = false;
    public bool $hasDefault = false;
    public mixed $default = null;
    public ?string $foreignTable = null;
    public ?string $foreignColumn = null;
    public ?string $onDelete = null;

    public function __construct(
        public string $name,
        public string $type
    ) {
    }

    public function nullable(bool $value = true): static
    {
        $this->nullable = $value;
        return $this;
    }

    public function unique(bool $value = true): static
    {
        $this->unique = $value;
        return $this;
    }

    public function primary(bool $value = true): static
    {
        $this->primary = $value;
        return $this;
    }

    public function autoIncrement(bool $value = true): static
    {
        $this->autoIncrement = $value;
        return $this;
    }

    public function unsigned(bool $value = true): static
    {
        $this->unsigned = $value;
        return $this;
    }

    public function default(mixed $value): static
    {
        $this->hasDefault = true;
        $this->default = $value;
        return $this;
    }

    public function constrained(?string $table = null, string $column = 'id'): static
    {
        if ($table === null) {
            $base = preg_replace('/_id$/', '', $this->name);
            $table = str_ends_with((string) $base, 's') ? (string) $base : $base . 's';
        }
        $this->foreignTable = $table;
        $this->foreignColumn = $column;
        return $this;
    }

    public function cascadeOnDelete(): static
    {
        $this->onDelete = 'CASCADE';
        return $this;
    }

    public function toSql(string $driver = 'mysql'): string
    {
        $sql = "`{$this->name}` {$this->type}";

        if ($this->unsigned && $driver === 'mysql') {
            $sql .= ' UNSIGNED';
        }

        if (!$this->nullable) {
            $sql .= ' NOT NULL';
        } else {
            $sql .= ' NULL';
        }

        if ($this->autoIncrement) {
            $sql .= $driver === 'sqlite' ? ' PRIMARY KEY AUTOINCREMENT' : ' AUTO_INCREMENT';
        }

        if ($this->hasDefault) {
            $sql .= ' DEFAULT ' . $this->formatDefault($this->default);
        }

        if ($this->unique) {
            $sql .= ' UNIQUE';
        }

        return $sql;
    }

    protected function formatDefault(mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }
        if (strtoupper((string) $value) === 'CURRENT_TIMESTAMP') {
            return 'CURRENT_TIMESTAMP';
        }
        return "'" . str_replace("'", "''", (string) $value) . "'";
    }
}
