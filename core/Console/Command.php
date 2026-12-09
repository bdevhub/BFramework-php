<?php

declare(strict_types=1);

namespace BFramework\Console;

use BFramework\Foundation\Application as BaseApplication;

abstract class Command
{
    protected string $signature = '';

    protected string $description = '';

    public function __construct(protected BaseApplication $app)
    {
    }

    public function getName(): string
    {
        return explode(' ', trim($this->signature))[0];
    }

    public function getSignature(): string
    {
        return $this->signature;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    /**
     * @param string[] $args
     * @param array<string, string|bool> $options
     */
    abstract public function handle(array $args, array $options): int;

    protected function info(string $message): void
    {
        echo "\033[32m{$message}\033[0m" . PHP_EOL;
    }

    protected function warn(string $message): void
    {
        echo "\033[33m{$message}\033[0m" . PHP_EOL;
    }

    protected function error(string $message): void
    {
        echo "\033[31m{$message}\033[0m" . PHP_EOL;
    }

    protected function line(string $message = ''): void
    {
        echo $message . PHP_EOL;
    }
}
