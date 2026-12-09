<?php

declare(strict_types=1);

namespace BFramework\Support\Facades;

use BFramework\Foundation\Application;
use RuntimeException;

abstract class Facade
{
    protected static ?Application $app = null;

    public static function setFacadeApplication(Application $app): void
    {
        static::$app = $app;
    }

    abstract protected static function getFacadeAccessor(): string;

    public static function getFacadeRoot(): mixed
    {
        $app = static::$app ?? Application::getInstance();
        if ($app === null) {
            throw new RuntimeException('Facade application instance has not been set.');
        }

        return $app->make(static::getFacadeAccessor());
    }

    /**
     * @param array<int, mixed> $arguments
     */
    public static function __callStatic(string $method, array $arguments): mixed
    {
        $instance = static::getFacadeRoot();
        return $instance->$method(...$arguments);
    }
}
