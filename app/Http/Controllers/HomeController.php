<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use BFramework\Foundation\Application;
use BFramework\Http\Response;

class HomeController extends Controller
{
    public function index(Application $app): Response
    {
        return $this->view('welcome', [
            'version' => $app->version(),
            'phpVersion' => PHP_VERSION,
            'env' => $app->environment(),
            'features' => [
                ['title' => 'IoC Container & Facades', 'desc' => 'Auto-wiring Dependency Injection via Reflection and Laravel-style Facades.'],
                ['title' => 'Router & Middleware', 'desc' => 'REST routes, route groups, named routes, and composable middleware pipelines.'],
                ['title' => 'Blade-like Views', 'desc' => 'Supports @extends, @section, @yield, @if, @foreach, @csrf with compiled cache.'],
                ['title' => 'Query Builder & ORM', 'desc' => 'Prepared-statement Query Builder, Active Record Models, and Schema Migrations.'],
                ['title' => 'Validation & Auth', 'desc' => 'Expressive request validation, Session flash data, CSRF protection, and Auth.'],
                ['title' => 'bframe CLI', 'desc' => 'Artisan-style CLI for serving, generating controllers/models/migrations, and migrating.'],
            ],
        ]);
    }
}
