<?php

declare(strict_types=1);

namespace BFramework\Console\Commands;

class NewCommand extends CreateCommand
{
    protected string $signature = 'new';

    protected string $description = 'Create an application: bframe new [directory] (defaults to current directory)';
}
