<?php

declare(strict_types=1);

namespace BFramework\Console\Commands;

use BFramework\Console\Command;

class MakeModelCommand extends Command
{
    protected string $signature = 'make:model';

    protected string $description = 'Create a new ORM model class (supports -m to also create migration)';

    public function handle(array $args, array $options): int
    {
        $name = $args[0] ?? '';
        if ($name === '') {
            $this->error('Please provide a model name, e.g.: php bframe make:model Product');
            return 1;
        }

        $className = preg_replace('/[^a-zA-Z0-9_]/', '', $name);
        $table = strtolower((string) preg_replace('/(?<!^)[A-Z]/', '_$0', (string) $className));
        if (!str_ends_with($table, 's')) {
            $table .= 's';
        }

        $targetDir = $this->app->basePath('app/Models');
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0775, true);
        }

        $filePath = $targetDir . DIRECTORY_SEPARATOR . $className . '.php';
        if (is_file($filePath)) {
            $this->error("Model already exists: {$filePath}");
            return 1;
        }

        $stub = <<<PHP
<?php

declare(strict_types=1);

namespace App\Models;

use BFramework\Database\Model;

class {$className} extends Model
{
    protected string \$table = '{$table}';

    protected array \$fillable = [];
}
PHP;

        file_put_contents($filePath, $stub . PHP_EOL);
        $this->info("Model created successfully: {$filePath}");

        if (!empty($options['m']) || !empty($options['migration'])) {
            $migrationCmd = new MakeMigrationCommand($this->app);
            $migrationCmd->handle(["create_{$table}_table"], []);
        }

        return 0;
    }
}
