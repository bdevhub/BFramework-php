<?php

declare(strict_types=1);

// Run only for a root application created with Composer create-project.
$root = dirname(__DIR__, 2);
$file = $root . '/composer.json';
$composer = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
$composer['autoload']['psr-4']['App\\'] = 'app/';
unset($composer['autoload-dev']['psr-4']['App\\']);
if (empty($composer['autoload-dev']['psr-4'])) {
    unset($composer['autoload-dev']['psr-4']);
}
if (empty($composer['autoload-dev'])) {
    unset($composer['autoload-dev']);
}
file_put_contents($file, json_encode($composer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL);
if (!is_file($root . '/.env')) {
    copy($root . '/.env.example', $root . '/.env');
}
foreach (['cache/views', 'logs', 'sessions'] as $directory) {
    $path = $root . '/storage/' . $directory;
    if (!is_dir($path) && !mkdir($path, 0775, true) && !is_dir($path)) {
        throw new RuntimeException("Unable to create {$path}");
    }
}
echo "Application ready. Run: php bframe serve\n";
