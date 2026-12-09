<?php

declare(strict_types=1);

namespace BFramework\Console\Commands;

use BFramework\Console\Command;

class MakeMigrationCommand extends Command
{
    protected string $signature = 'make:migration';

    protected string $description = 'Create a new database migration file';

    public function handle(array $args, array $options): int
    {
        $name = $args[0] ?? '';
        if ($name === '') {
            $this->error('Please provide a migration name, e.g.: php bframe make:migration create_products_table');
            return 1;
        }

        $cleanName = strtolower((string) preg_replace('/[^a-zA-Z0-9_]/', '_', $name));
        $table = 'items';
        if (preg_match('/^create_(.+)_table$/', $cleanName, $matches) === 1) {
            $table = $matches[1];
        }

        $dir = $this->app->databasePath('migrations');
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $fileName = date('Y_m_d_His') . '_' . $cleanName . '.php';
        $filePath = $dir . DIRECTORY_SEPARATOR . $fileName;

        $stub = <<<PHP
<?php

declare(strict_types=1);

use BFramework\Database\Schema\Blueprint;
use BFramework\Database\Schema\Migration;
use BFramework\Database\Schema\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('{$table}', function (Blueprint \$table) {
            \$table->id();
            \$table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('{$table}');
    }
};
PHP;

        file_put_contents($filePath, $stub . PHP_EOL);
        $this->info("Migration created successfully: {$filePath}");
        return 0;
    }
}
