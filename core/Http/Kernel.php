<?php

declare(strict_types=1);

namespace BFramework\Http;

use BFramework\Exceptions\Handler;
use BFramework\Foundation\Application;
use BFramework\Routing\Router;
use BFramework\Session\Session;
use Closure;
use Throwable;

class Kernel
{
    /** @var array<int, class-string<MiddlewareInterface>> */
    protected array $middleware = [];

    /** @var array<string, array<int, class-string<MiddlewareInterface>>> */
    protected array $middlewareGroups = [
        'web' => [],
        'api' => [],
    ];

    /** @var array<string, class-string<MiddlewareInterface>> */
    protected array $routeMiddleware = [];

    public function __construct(
        protected Application $app,
        protected Router $router
    ) {
    }

    /**
     * @param array<int, class-string<MiddlewareInterface>> $middleware
     */
    public function setMiddleware(array $middleware): void
    {
        $this->middleware = $middleware;
    }

    /**
     * @param array<string, array<int, class-string<MiddlewareInterface>>> $groups
     */
    public function setMiddlewareGroups(array $groups): void
    {
        $this->middlewareGroups = array_merge($this->middlewareGroups, $groups);
    }

    /**
     * @param array<string, class-string<MiddlewareInterface>> $aliases
     */
    public function setRouteMiddleware(array $aliases): void
    {
        $this->routeMiddleware = array_merge($this->routeMiddleware, $aliases);
    }

    public function handle(Request $request): Response
    {
        $this->app->instance(Request::class, $request);
        $this->app->instance('request', $request);

        try {
            $this->app->boot();

            /** @var Session $session */
            $session = $this->app->make('session');
            $session->start();

            $pipeline = $this->buildPipeline(
                $this->middleware,
                fn (Request $req) => $this->dispatchToRouter($req)
            );

            $response = $pipeline($request);
            $session->ageFlashData();

            return $response;
        } catch (Throwable $e) {
            /** @var Handler $handler */
            $handler = $this->app->make(Handler::class);
            $response = $handler->render($request, $e);

            /** @var Session $session */
            $session = $this->app->make('session');
            if ($session->isStarted() && !$response instanceof RedirectResponse) {
                $session->ageFlashData();
            }

            return $response;
        }
    }

    protected function dispatchToRouter(Request $request): Response
    {
        $matched = $this->router->matchRoute($request);

        $middlewareClasses = $this->resolveMiddlewareNames($matched['route']->getMiddleware());

        $pipeline = $this->buildPipeline(
            $middlewareClasses,
            fn (Request $req) => $this->router->runRoute($matched['route'], $matched['params'], $req)
        );

        return $pipeline($request);
    }

    /**
     * @param string[] $names
     * @return array<int, class-string<MiddlewareInterface>>
     */
    protected function resolveMiddlewareNames(array $names): array
    {
        $resolved = [];
        foreach ($names as $name) {
            if (isset($this->middlewareGroups[$name])) {
                foreach ($this->middlewareGroups[$name] as $groupItem) {
                    $resolved[] = $this->routeMiddleware[$groupItem] ?? $groupItem;
                }
            } elseif (isset($this->routeMiddleware[$name])) {
                $resolved[] = $this->routeMiddleware[$name];
            } else {
                $resolved[] = $name;
            }
        }
        return array_values(array_unique($resolved));
    }

    /**
     * @param array<int, class-string<MiddlewareInterface>> $middlewareList
     */
    protected function buildPipeline(array $middlewareList, Closure $destination): Closure
    {
        return array_reduce(
            array_reverse($middlewareList),
            function (Closure $next, string $middlewareClass): Closure {
                return function (Request $request) use ($next, $middlewareClass): Response {
                    $middleware = $this->app->make($middlewareClass);
                    return $middleware->handle($request, $next);
                };
            },
            $destination
        );
    }
}
