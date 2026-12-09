<?php

declare(strict_types=1);

namespace BFramework\Console\Commands;

use BFramework\Console\Command;
use BFramework\Routing\Router;

class RouteListCommand extends Command
{
    protected string $signature = 'route:list';

    protected string $description = 'List all registered routes';

    public function handle(array $args, array $options): int
    {
        /** @var Router $router */
        $router = $this->app->make('router');
        $routes = $router->getRoutes();

        if (empty($routes)) {
            $this->warn('No routes registered.');
            return 0;
        }

        $header = sprintf("%-10s %-26s %-18s %-38s %s", 'METHOD', 'URI', 'NAME', 'ACTION', 'MIDDLEWARE');
        $this->info($header);
        $this->line(str_repeat('-', 112));

        foreach ($routes as $route) {
            printf(
                "%-10s %-26s %-18s %-38s %s\n",
                implode('|', $route->getMethods()),
                $route->getUri(),
                $route->getName() ?? '-',
                $route->getActionName(),
                implode(', ', $route->getMiddleware()) ?: '-'
            );
        }

        return 0;
    }
}
