<?php

declare(strict_types=1);

namespace BFramework\Console\Commands;

use BFramework\Console\Command;

class ServeCommand extends Command
{
    protected string $signature = 'serve';

    protected string $description = 'Serve the application on the PHP development server';

    public function handle(array $args, array $options): int
    {
        $host = is_string($options['host'] ?? null) ? $options['host'] : '127.0.0.1';
        $port = is_string($options['port'] ?? null) ? $options['port'] : '8000';
        $publicDir = $this->app->publicPath();
        $routerScript = $publicDir . DIRECTORY_SEPARATOR . 'index.php';

        $this->info("BFramework development server started: http://{$host}:{$port}");
        $this->line('Press Ctrl+C to stop the server.');

        $cmd = sprintf(
            '%s -S %s:%s -t %s %s',
            escapeshellarg(PHP_BINARY),
            escapeshellarg($host),
            escapeshellarg($port),
            escapeshellarg($publicDir),
            escapeshellarg($routerScript)
        );

        passthru($cmd, $exitCode);
        return (int) $exitCode;
    }
}
