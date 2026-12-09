<?php

declare(strict_types=1);

namespace BFramework\Database\Schema;

abstract class Migration
{
    abstract public function up(): void;

    abstract public function down(): void;
}
