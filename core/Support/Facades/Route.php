<?php

declare(strict_types=1);

namespace BFramework\Support\Facades;

/**
 * @method static \BFramework\Routing\Route get(string $uri, \Closure|array|string $action)
 * @method static \BFramework\Routing\Route post(string $uri, \Closure|array|string $action)
 * @method static \BFramework\Routing\Route put(string $uri, \Closure|array|string $action)
 * @method static \BFramework\Routing\Route patch(string $uri, \Closure|array|string $action)
 * @method static \BFramework\Routing\Route delete(string $uri, \Closure|array|string $action)
 * @method static \BFramework\Routing\Route any(string $uri, \Closure|array|string $action)
 * @method static \BFramework\Routing\Route match(array $methods, string $uri, \Closure|array|string $action)
 * @method static void resource(string $name, string $controller)
 * @method static void group(array $attributes, \Closure $callback)
 * @method static string route(string $name, array $params = [])
 * @method static \BFramework\Routing\Route[] getRoutes()
 */
class Route extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'router';
    }
}
