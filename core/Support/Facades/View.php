<?php

declare(strict_types=1);

namespace BFramework\Support\Facades;

/**
 * @method static string make(string $view, array $data = [])
 * @method static void share(string $key, mixed $value)
 * @method static bool exists(string $view)
 */
class View extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'view';
    }
}
