<?php

declare(strict_types=1);

namespace BFramework\Database\Schema;

class Blueprint
{
    /** @var ColumnDefinition[] */
    protected array $columns = [];

    public function __construct(protected string $table)
    {
    }

    public function id(string $column = 'id'): ColumnDefinition
    {
        return $this->addColumn($column, 'BIGINT')->unsigned()->primary()->autoIncrement();
    }

    public function string(string $column, int $length = 255): ColumnDefinition
    {
        return $this->addColumn($column, "VARCHAR({$length})");
    }

    public function text(string $column): ColumnDefinition
    {
        return $this->addColumn($column, 'TEXT');
    }

    public function integer(string $column): ColumnDefinition
    {
        return $this->addColumn($column, 'INT');
    }

    public function bigInteger(string $column): ColumnDefinition
    {
        return $this->addColumn($column, 'BIGINT');
    }

    public function foreignId(string $column): ColumnDefinition
    {
        return $this->bigInteger($column)->unsigned();
    }

    public function boolean(string $column): ColumnDefinition
    {
        return $this->addColumn($column, 'TINYINT(1)')->default(false);
    }

    public function decimal(string $column, int $precision = 10, int $scale = 2): ColumnDefinition
    {
        return $this->addColumn($column, "DECIMAL({$precision}, {$scale})");
    }

    public function timestamp(string $column): ColumnDefinition
    {
        return $this->addColumn($column, 'TIMESTAMP')->nullable();
    }

    public function timestamps(): void
    {
        $this->timestamp('created_at');
        $this->timestamp('updated_at');
    }

    protected function addColumn(string $name, string $type): ColumnDefinition
    {
        $column = new ColumnDefinition($name, $type);
        $this->columns[] = $column;
        return $column;
    }

    public function toSql(string $driver = 'mysql'): string
    {
        $definitions = [];
        $primaryKeys = [];
        $foreignKeys = [];

        foreach ($this->columns as $column) {
            $definitions[] = '    ' . $column->toSql($driver);

            if ($column->primary && !($driver === 'sqlite' && $column->autoIncrement)) {
                $primaryKeys[] = "`{$column->name}`";
            }

            if ($column->foreignTable !== null && $column->foreignColumn !== null) {
                $fk = "    FOREIGN KEY (`{$column->name}`) REFERENCES `{$column->foreignTable}`(`{$column->foreignColumn}`)";
                if ($column->onDelete !== null) {
                    $fk .= " ON DELETE {$column->onDelete}";
                }
                $foreignKeys[] = $fk;
            }
        }

        if (!empty($primaryKeys)) {
            $definitions[] = '    PRIMARY KEY (' . implode(', ', $primaryKeys) . ')';
        }

        foreach ($foreignKeys as $fk) {
            $definitions[] = $fk;
        }

        $body = implode(",\n", $definitions);
        $suffix = $driver === 'mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';

        return "CREATE TABLE IF NOT EXISTS `{$this->table}` (\n{$body}\n){$suffix}";
    }
}
