<?php

declare(strict_types=1);

namespace BFramework\Console;

use BFramework\Console\Commands\CreateCommand;
use BFramework\Console\Commands\NewCommand;
use BFramework\Console\Commands\MakeControllerCommand;
use BFramework\Console\Commands\MakeMiddlewareCommand;
use BFramework\Console\Commands\MakeMigrationCommand;
use BFramework\Console\Commands\MakeModelCommand;
use BFramework\Console\Commands\MigrateCommand;
use BFramework\Console\Commands\MigrateRollbackCommand;
use BFramework\Console\Commands\RouteListCommand;
use BFramework\Console\Commands\ServeCommand;
use BFramework\Console\Commands\ViewClearCommand;
use BFramework\Foundation\Application as BaseApplication;
use Throwable;

class Application
{
    /** @var array<string, Command> */
    protected array $commands = [];

    public function __construct(protected BaseApplication $app)
    {
        $this->registerDefaultCommands();
    }

    protected function registerDefaultCommands(): void
    {
        $classes = [
            CreateCommand::class,
            NewCommand::class,
            ServeCommand::class,
            RouteListCommand::class,
            MakeControllerCommand::class,
            MakeModelCommand::class,
            MakeMigrationCommand::class,
            MakeMiddlewareCommand::class,
            MigrateCommand::class,
            MigrateRollbackCommand::class,
            ViewClearCommand::class,
        ];

        foreach ($classes as $class) {
            $this->register(new $class($this->app));
        }
    }

    public function register(Command $command): void
    {
        $this->commands[$command->getName()] = $command;
    }

    /**
     * @param string[] $argv
     */
    public function run(array $argv): int
    {
        $commandName = $argv[1] ?? 'list';

        if (in_array($commandName, ['list', '--help', '-h'], true)) {
            $this->renderHelp();
            return 0;
        }

        if (in_array($commandName, ['--version', '-V'], true)) {
            echo "BFramework CLI v" . $this->app->version() . PHP_EOL;
            return 0;
        }

        if (!isset($this->commands[$commandName])) {
            echo "\033[31mCommand [{$commandName}] is not defined.\033[0m" . PHP_EOL;
            echo "Run 'php bframe list' to see all available commands." . PHP_EOL;
            return 1;
        }

        [$args, $options] = $this->parseTokens(array_slice($argv, 2));

        try {
            $this->app->boot();
            return $this->commands[$commandName]->handle($args, $options);
        } catch (Throwable $e) {
            echo "\033[31mError: {$e->getMessage()}\033[0m" . PHP_EOL;
            return 1;
        }
    }

    /**
     * @param string[] $tokens
     * @return array{0: string[], 1: array<string, string|bool>}
     */
    protected function parseTokens(array $tokens): array
    {
        $args = [];
        $options = [];

        foreach ($tokens as $token) {
            if (str_starts_with($token, '--')) {
                $pair = substr($token, 2);
                if (str_contains($pair, '=')) {
                    [$k, $v] = explode('=', $pair, 2);
                    $options[$k] = $v;
                } else {
                    $options[$pair] = true;
                }
            } elseif (str_starts_with($token, '-') && strlen($token) > 1) {
                $flag = substr($token, 1);
                $options[$flag] = true;
            } else {
                $args[] = $token;
            }
        }

        return [$args, $options];
    }

    protected function renderHelp(): void
    {
        $version = $this->app->version();
        echo "\033[36mBFramework\033[0m version \033[33m{$version}\033[0m" . PHP_EOL . PHP_EOL;
        echo "\033[33mUsage:\033[0m" . PHP_EOL;
        echo "  php bframe <command> [arguments] [options]" . PHP_EOL . PHP_EOL;
        echo "  bframe new [directory]  (defaults to current directory; global Composer installation)" . PHP_EOL . PHP_EOL;
        echo "\033[33mAvailable commands:\033[0m" . PHP_EOL;

        ksort($this->commands);
        foreach ($this->commands as $name => $command) {
            printf("  \033[32m%-22s\033[0m %s\n", $name, $command->getDescription());
        }
        echo PHP_EOL;
    }
}
