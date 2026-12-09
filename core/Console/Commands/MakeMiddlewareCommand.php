<?php

declare(strict_types=1);

namespace BFramework\Console\Commands;

use BFramework\Console\Command;

class MakeMiddlewareCommand extends Command
{
    protected string $signature = 'make:middleware';

    protected string $description = 'Create a new HTTP middleware class';

    public function handle(array $args, array $options): int
    {
        $name = $args[0] ?? '';
        if ($name === '') {
            $this->error('Please provide a middleware name, e.g.: php bframe make:middleware EnsureAdmin');
            return 1;
        }

        $className = preg_replace('/[^a-zA-Z0-9_]/', '', $name);
        $dir = $this->app->basePath('app/Http/Middleware');
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $filePath = $dir . DIRECTORY_SEPARATOR . $className . '.php';
        if (is_file($filePath)) {
            $this->error("Middleware already exists: {$filePath}");
            return 1;
        }

        $stub = <<<PHP
<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use BFramework\Http\MiddlewareInterface;
use BFramework\Http\Request;
use BFramework\Http\Response;
use Closure;

class {$className} implements MiddlewareInterface
{
    public function handle(Request \$request, Closure \$next): Response
    {
        return \$next(\$request);
    }
}
PHP;

        file_put_contents($filePath, $stub . PHP_EOL);
        $this->info("Middleware created successfully: {$filePath}");
        return 0;
    }
}
