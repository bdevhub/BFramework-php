<?php

declare(strict_types=1);

namespace BFramework\Console\Commands;

use BFramework\Console\Command;
use BFramework\Database\Connection;
use BFramework\Database\Schema\Migrator;

class MigrateRollbackCommand extends Command
{
    protected string $signature = 'migrate:rollback';

    protected string $description = 'Rollback the last batch of database migrations';

    public function handle(array $args, array $options): int
    {
        /** @var Connection $db */
        $db = $this->app->make('db');
        $migrator = new Migrator($db, $this->app->databasePath('migrations'));

        $rolledBack = $migrator->rollback();

        if (empty($rolledBack)) {
            $this->warn('Nothing to rollback.');
            return 0;
        }

        foreach ($rolledBack as $name) {
            $this->info("Rolled back: {$name}");
        }

        return 0;
    }
}
