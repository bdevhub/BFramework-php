<?php

declare(strict_types=1);

use BFramework\Auth\Auth;
use BFramework\Exceptions\HttpException;
use BFramework\Foundation\Application;
use BFramework\Foundation\Env;
use BFramework\Http\RedirectResponse;
use BFramework\Http\Request;
use BFramework\Http\Response;
use BFramework\Routing\Router;
use BFramework\Session\Session;
use BFramework\View\ViewFactory;

if (!function_exists('app')) {
    function app(?string $abstract = null, array $parameters = []): mixed
    {
        $instance = Application::getInstance();
        if ($abstract === null) {
            return $instance;
        }
        return $instance?->make($abstract, $parameters);
    }
}

if (!function_exists('env')) {
    function env(string $key, mixed $default = null): mixed
    {
        return Env::get($key, $default);
    }
}

if (!function_exists('config')) {
    function config(string $key, mixed $default = null): mixed
    {
        $config = app('config');
        return $config ? $config->get($key, $default) : $default;
    }
}

if (!function_exists('view')) {
    /**
     * @param array<string, mixed> $data
     */
    function view(string $name, array $data = []): Response
    {
        /** @var ViewFactory $factory */
        $factory = app('view');
        return Response::html($factory->make($name, $data));
    }
}

if (!function_exists('response')) {
    function response(string $content = '', int $status = 200, array $headers = []): Response
    {
        return Response::make($content, $status, $headers);
    }
}

if (!function_exists('redirect')) {
    function redirect(?string $to = null, int $status = 302): RedirectResponse
    {
        return new RedirectResponse($to ?? '/', $status);
    }
}

if (!function_exists('back')) {
    function back(int $status = 302): RedirectResponse
    {
        /** @var Request|null $request */
        $request = app('request');
        return new RedirectResponse($request ? $request->referer('/') : '/', $status);
    }
}

if (!function_exists('route')) {
    /**
     * @param array<string, mixed> $params
     */
    function route(string $name, array $params = []): string
    {
        /** @var Router $router */
        $router = app('router');
        return $router->route($name, $params);
    }
}

if (!function_exists('url')) {
    function url(string $path = ''): string
    {
        $base = rtrim((string) config('app.url', 'http://127.0.0.1:8000'), '/');
        return $base . '/' . ltrim($path, '/');
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        return '/' . ltrim($path, '/');
    }
}

if (!function_exists('session')) {
    function session(?string $key = null, mixed $default = null): mixed
    {
        /** @var Session $session */
        $session = app('session');
        if ($key === null) {
            return $session;
        }
        return $session->get($key, $default);
    }
}

if (!function_exists('old')) {
    function old(string $key, mixed $default = ''): mixed
    {
        /** @var Session $session */
        $session = app('session');
        return $session->old($key, $default);
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        /** @var Session $session */
        $session = app('session');
        return $session->token();
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        $token = htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8');
        return '<input type="hidden" name="_token" value="' . $token . '">';
    }
}

if (!function_exists('method_field')) {
    function method_field(string $method): string
    {
        $safe = htmlspecialchars(strtoupper($method), ENT_QUOTES, 'UTF-8');
        return '<input type="hidden" name="_method" value="' . $safe . '">';
    }
}

if (!function_exists('auth')) {
    function auth(): Auth
    {
        /** @var Auth $auth */
        $auth = app('auth');
        return $auth;
    }
}

if (!function_exists('abort')) {
    function abort(int $code, string $message = ''): never
    {
        throw new HttpException($code, $message);
    }
}

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('dd')) {
    function dd(mixed ...$vars): never
    {
        echo '<pre style="background:#0f172a;color:#38bdf8;padding:16px;border-radius:8px;font-family:monospace;">';
        foreach ($vars as $var) {
            var_dump($var);
        }
        echo '</pre>';
        exit(1);
    }
}
