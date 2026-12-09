<?php

declare(strict_types=1);

namespace BFramework\Console\Commands;

use BFramework\Console\Command;
use BFramework\Database\Connection;
use BFramework\Database\Schema\Migrator;

class MigrateCommand extends Command
{
    protected string $signature = 'migrate';

    protected string $description = 'Run all pending database migrations';

    public function handle(array $args, array $options): int
    {
        /** @var Connection $db */
        $db = $this->app->make('db');
        $migrator = new Migrator($db, $this->app->databasePath('migrations'));

        $executed = $migrator->migrate();

        if (empty($executed)) {
            $this->warn('Nothing to migrate.');
            return 0;
        }

        foreach ($executed as $name) {
            $this->info("Migrated: {$name}");
        }

        return 0;
    }
}
