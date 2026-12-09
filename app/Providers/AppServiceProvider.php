<?php

declare(strict_types=1);

namespace App\Providers;

use BFramework\Foundation\ServiceProvider;
use BFramework\Support\Facades\View;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Bind custom services or interfaces into $this->app here
    }

    public function boot(): void
    {
        View::share('appName', config('app.name', 'BFramework'));
    }
}
