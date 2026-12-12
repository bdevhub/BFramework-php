<?php

declare(strict_types=1);

use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use BFramework\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

// Authentication examples are available after opting into a database.
if (config('database.default') !== 'none') {
    Route::group(['middleware' => ['guest']], function () {
        Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'login']);
        Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
        Route::post('/register', [AuthController::class, 'register']);
    });

    Route::post('/logout', [AuthController::class, 'logout'])
        ->middleware('auth')
        ->name('logout');
}
