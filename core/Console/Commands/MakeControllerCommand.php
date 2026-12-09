<?php

declare(strict_types=1);

namespace BFramework\Console\Commands;

use BFramework\Console\Command;

class MakeControllerCommand extends Command
{
    protected string $signature = 'make:controller';

    protected string $description = 'Create a new controller class (supports --resource)';

    public function handle(array $args, array $options): int
    {
        $name = $args[0] ?? '';
        if ($name === '') {
            $this->error('Please provide a controller name, e.g.: php bframe make:controller PostController');
            return 1;
        }

        $name = str_replace('/', '\\', trim($name, '/\\'));
        $parts = explode('\\', $name);
        $className = array_pop($parts);
        $subNamespace = empty($parts) ? '' : '\\' . implode('\\', $parts);
        $subPath = empty($parts) ? '' : implode(DIRECTORY_SEPARATOR, $parts) . DIRECTORY_SEPARATOR;

        $targetDir = $this->app->basePath('app/Http/Controllers/' . $subPath);
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0775, true);
        }

        $filePath = $targetDir . $className . '.php';
        if (is_file($filePath)) {
            $this->error("Controller already exists: {$filePath}");
            return 1;
        }

        $isResource = (bool) ($options['resource'] ?? $options['r'] ?? false);
        $methods = $isResource ? $this->resourceMethods() : $this->emptyMethods();

        $stub = <<<PHP
<?php

declare(strict_types=1);

namespace App\Http\Controllers{$subNamespace};

use App\Http\Controllers\Controller;
use BFramework\Http\Request;
use BFramework\Http\Response;

class {$className} extends Controller
{
{$methods}
}
PHP;

        file_put_contents($filePath, $stub . PHP_EOL);
        $this->info("Controller created successfully: {$filePath}");
        return 0;
    }

    protected function emptyMethods(): string
    {
        return <<<'PHP'
    public function index(Request $request): Response
    {
        return Response::html('Controller index');
    }
PHP;
    }

    protected function resourceMethods(): string
    {
        return <<<'PHP'
    public function index(): Response
    {
        return Response::json(['data' => []]);
    }

    public function create(): Response
    {
        return Response::html('Create form');
    }

    public function store(Request $request): Response
    {
        return Response::json(['created' => true], 201);
    }

    public function show(string $id): Response
    {
        return Response::json(['id' => $id]);
    }

    public function edit(string $id): Response
    {
        return Response::html("Edit #{$id}");
    }

    public function update(Request $request, string $id): Response
    {
        return Response::json(['updated' => $id]);
    }

    public function destroy(string $id): Response
    {
        return Response::json(['deleted' => $id]);
    }
PHP;
    }
}
