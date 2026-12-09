<?php

declare(strict_types=1);

namespace BFramework\Database\Schema;

use BFramework\Database\Connection;
use RuntimeException;

class Migrator
{
    public function __construct(
        protected Connection $connection,
        protected string $migrationsPath
    ) {
    }

    public function ensureRepository(): void
    {
        Schema::create('migrations', function (Blueprint $table) {
            $table->id();
            $table->string('migration')->unique();
            $table->integer('batch');
            $table->timestamp('migrated_at')->default('CURRENT_TIMESTAMP');
        });
    }

    /**
     * @return string[] List of migration names that were executed
     */
    public function migrate(): array
    {
        $this->ensureRepository();

        $ran = $this->getRanMigrations();
        $files = $this->getMigrationFiles();
        $pending = array_filter($files, fn (string $file) => !in_array(pathinfo($file, PATHINFO_FILENAME), $ran, true));

        if (empty($pending)) {
            return [];
        }

        $batch = $this->getNextBatchNumber();
        $executed = [];

        foreach ($pending as $file) {
            $name = pathinfo($file, PATHINFO_FILENAME);
            $migration = $this->resolveMigration($file);
            $migration->up();

            $this->connection->table('migrations')->insert([
                'migration' => $name,
                'batch' => $batch,
            ]);

            $executed[] = $name;
        }

        return $executed;
    }

    /**
     * @return string[] List of migration names that were rolled back
     */
    public function rollback(): array
    {
        $this->ensureRepository();

        $lastBatch = $this->getLastBatchNumber();
        if ($lastBatch === 0) {
            return [];
        }

        $rows = $this->connection->table('migrations')
            ->where('batch', '=', $lastBatch)
            ->orderBy('id', 'DESC')
            ->get();

        $rolledBack = [];
        foreach ($rows as $row) {
            $name = (string) $row['migration'];
            $file = rtrim($this->migrationsPath, '/\\') . DIRECTORY_SEPARATOR . $name . '.php';
            if (is_file($file)) {
                $migration = $this->resolveMigration($file);
                $migration->down();
            }

            $this->connection->table('migrations')->where('migration', '=', $name)->delete();
            $rolledBack[] = $name;
        }

        return $rolledBack;
    }

    /**
     * @return string[]
     */
    protected function getRanMigrations(): array
    {
        $rows = $this->connection->table('migrations')->select('migration')->get();
        return array_map(fn (array $row) => (string) $row['migration'], $rows);
    }

    /**
     * @return string[]
     */
    protected function getMigrationFiles(): array
    {
        if (!is_dir($this->migrationsPath)) {
            return [];
        }
        $files = glob(rtrim($this->migrationsPath, '/\\') . DIRECTORY_SEPARATOR . '*.php') ?: [];
        sort($files);
        return $files;
    }

    protected function getLastBatchNumber(): int
    {
        $row = $this->connection->selectOne('SELECT MAX(batch) AS max_batch FROM migrations');
        return (int) ($row['max_batch'] ?? 0);
    }

    protected function getNextBatchNumber(): int
    {
        return $this->getLastBatchNumber() + 1;
    }

    protected function resolveMigration(string $file): Migration
    {
        $instance = require $file;
        if (!$instance instanceof Migration) {
            throw new RuntimeException("Migration file [{$file}] must return an instance of " . Migration::class);
        }
        return $instance;
    }
}
