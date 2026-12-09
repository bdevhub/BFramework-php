<?php

declare(strict_types=1);

use App\Http\Middleware\Authenticate;
use App\Http\Middleware\GuestMiddleware;
use App\Http\Middleware\VerifyCsrfToken;
use App\Providers\AppServiceProvider;
use BFramework\Foundation\Application;
use BFramework\Http\Kernel;
use BFramework\Support\Facades\Route;

$app = new Application(dirname(__DIR__));

// Register application service providers
$app->register(AppServiceProvider::class);

// Configure HTTP Kernel middleware groups and aliases
/** @var Kernel $kernel */
$kernel = $app->make(Kernel::class);

$kernel->setMiddlewareGroups([
    'web' => [
        VerifyCsrfToken::class,
    ],
    'api' => [],
]);

$kernel->setRouteMiddleware([
    'auth' => Authenticate::class,
    'guest' => GuestMiddleware::class,
    'csrf' => VerifyCsrfToken::class,
]);

// Load web routes with `web` middleware group
Route::group(['middleware' => ['web']], function () use ($app) {
    $webRoutes = $app->routesPath('web.php');
    if (is_file($webRoutes)) {
        require $webRoutes;
    }
});

// Load API routes with `/api` prefix and `api` middleware group
Route::group(['prefix' => 'api', 'middleware' => ['api']], function () use ($app) {
    $apiRoutes = $app->routesPath('api.php');
    if (is_file($apiRoutes)) {
        require $apiRoutes;
    }
});

return $app;
