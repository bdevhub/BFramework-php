<?php

declare(strict_types=1);

namespace BFramework\Console\Commands;

use BFramework\Console\Command;
use BFramework\View\ViewFactory;

class ViewClearCommand extends Command
{
    protected string $signature = 'view:clear';

    protected string $description = 'Clear all compiled Blade view cache files';

    public function handle(array $args, array $options): int
    {
        /** @var ViewFactory $view */
        $view = $this->app->make('view');
        $count = $view->getCompiler()->clearCache();

        $this->info("Cleared {$count} compiled view file(s).");
        return 0;
    }
}
