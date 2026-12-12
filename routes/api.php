<?php

declare(strict_types=1);

use App\Http\Controllers\Api\PostApiController;
use BFramework\Foundation\Application;
use BFramework\Support\Facades\Route;

Route::get('/health', function (Application $app) {
    return [
        'status' => 'ok',
        'framework' => 'BFramework',
        'version' => $app->version(),
        'php' => PHP_VERSION,
        'timestamp' => date(DATE_ATOM),
    ];
})->name('api.health');

if (config('database.default') !== 'none') {
    Route::get('/posts', [PostApiController::class, 'index'])->name('api.posts.index');
    Route::post('/posts', [PostApiController::class, 'store'])->name('api.posts.store');
    Route::get('/posts/{id}', [PostApiController::class, 'show'])->name('api.posts.show');
}
