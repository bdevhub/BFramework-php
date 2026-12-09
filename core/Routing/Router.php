<?php

declare(strict_types=1);

namespace BFramework\Routing;

use BFramework\Exceptions\HttpException;
use BFramework\Foundation\Application;
use BFramework\Http\Request;
use BFramework\Http\Response;
use Closure;
use JsonSerializable;
use RuntimeException;

class Router
{
    /** @var Route[] */
    protected array $routes = [];

    /** @var array<int, array{prefix?: string, middleware?: string[], name?: string}> */
    protected array $groupStack = [];

    public function __construct(protected Application $app)
    {
    }

    public function get(string $uri, Closure|array|string $action): Route
    {
        return $this->addRoute(['GET'], $uri, $action);
    }

    public function post(string $uri, Closure|array|string $action): Route
    {
        return $this->addRoute(['POST'], $uri, $action);
    }

    public function put(string $uri, Closure|array|string $action): Route
    {
        return $this->addRoute(['PUT'], $uri, $action);
    }

    public function patch(string $uri, Closure|array|string $action): Route
    {
        return $this->addRoute(['PATCH'], $uri, $action);
    }

    public function delete(string $uri, Closure|array|string $action): Route
    {
        return $this->addRoute(['DELETE'], $uri, $action);
    }

    public function any(string $uri, Closure|array|string $action): Route
    {
        return $this->addRoute(['ANY'], $uri, $action);
    }

    /**
     * @param string[] $methods
     */
    public function match(array $methods, string $uri, Closure|array|string $action): Route
    {
        return $this->addRoute($methods, $uri, $action);
    }

    /**
     * Register standard RESTful resource routes.
     *
     * @param class-string $controller
     */
    public function resource(string $name, string $controller): void
    {
        $base = '/' . trim($name, '/');
        $routeName = trim(str_replace('/', '.', $name), '.');

        $this->get($base, [$controller, 'index'])->name("{$routeName}.index");
        $this->get("{$base}/create", [$controller, 'create'])->name("{$routeName}.create");
        $this->post($base, [$controller, 'store'])->name("{$routeName}.store");
        $this->get("{$base}/{id}", [$controller, 'show'])->name("{$routeName}.show");
        $this->get("{$base}/{id}/edit", [$controller, 'edit'])->name("{$routeName}.edit");
        $this->put("{$base}/{id}", [$controller, 'update'])->name("{$routeName}.update");
        $this->patch("{$base}/{id}", [$controller, 'update']);
        $this->delete("{$base}/{id}", [$controller, 'destroy'])->name("{$routeName}.destroy");
    }

    /**
     * Group routes with shared prefix, middleware, or name prefix.
     *
     * @param array{prefix?: string, middleware?: string|string[], name?: string} $attributes
     */
    public function group(array $attributes, Closure $callback): void
    {
        $normalized = [
            'prefix' => isset($attributes['prefix']) ? trim((string) $attributes['prefix'], '/') : '',
            'middleware' => isset($attributes['middleware'])
                ? (is_array($attributes['middleware']) ? $attributes['middleware'] : [$attributes['middleware']])
                : [],
            'name' => isset($attributes['name']) ? (string) $attributes['name'] : '',
        ];

        $this->groupStack[] = $normalized;
        $callback($this);
        array_pop($this->groupStack);
    }

    /**
     * @param string[] $methods
     */
    protected function addRoute(array $methods, string $uri, Closure|array|string $action): Route
    {
        $prefix = '';
        $middleware = [];
        $namePrefix = '';

        foreach ($this->groupStack as $group) {
            if (!empty($group['prefix'])) {
                $prefix .= '/' . trim($group['prefix'], '/');
            }
            if (!empty($group['middleware'])) {
                $middleware = array_merge($middleware, $group['middleware']);
            }
            if (!empty($group['name'])) {
                $namePrefix .= $group['name'];
            }
        }

        $fullUri = rtrim($prefix, '/') . '/' . ltrim($uri, '/');
        if ($fullUri === '') {
            $fullUri = '/';
        }

        $route = new Route(
            $methods,
            $fullUri,
            $action,
            array_values(array_unique($middleware)),
            $namePrefix !== '' ? $namePrefix : null
        );

        $this->routes[] = $route;
        return $route;
    }

    /**
     * @return Route[]
     */
    public function getRoutes(): array
    {
        return $this->routes;
    }

    /**
     * @param array<string, mixed> $params
     */
    public function route(string $name, array $params = []): string
    {
        foreach ($this->routes as $route) {
            if ($route->getName() === $name) {
                return $route->buildUrl($params);
            }
        }

        throw new RuntimeException("Route [{$name}] not defined.");
    }

    /**
     * @return array{route: Route, params: array<string, string>}
     * @throws HttpException
     */
    public function matchRoute(Request $request): array
    {
        $method = $request->method();
        $path = $request->path();

        foreach ($this->routes as $route) {
            $params = $route->matches($method, $path);
            if ($params !== null) {
                return ['route' => $route, 'params' => $params];
            }
        }

        throw new HttpException(404, "Route [{$method} {$path}] not found.");
    }

    /**
     * @param array<string, string> $params
     */
    public function runRoute(Route $route, array $params, Request $request): Response
    {
        $action = $route->getAction();

        if (is_string($action) && str_contains($action, '@')) {
            [$controller, $method] = explode('@', $action, 2);
            $action = [$controller, $method];
        }

        $result = $this->app->call($action, $params);

        return $this->prepareResponse($result);
    }

    public function dispatch(Request $request): Response
    {
        $matched = $this->matchRoute($request);
        return $this->runRoute($matched['route'], $matched['params'], $request);
    }

    protected function prepareResponse(mixed $result): Response
    {
        if ($result instanceof Response) {
            return $result;
        }

        if (is_array($result) || $result instanceof JsonSerializable) {
            return Response::json($result);
        }

        return Response::html((string) $result);
    }
}
