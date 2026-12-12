<?php

declare(strict_types=1);

namespace BFramework\Console\Commands;

use BFramework\Console\Command;

class CreateCommand extends Command
{
    protected string $signature = 'create';

    protected string $description = 'Create a new BFramework application in the given directory';

    public function handle(array $args, array $options): int
    {
        $rawTarget = $args[0] ?? '.';
        $targetPath = $this->resolveTargetPath($rawTarget);
        $force = !empty($options['force']);
        $noInstall = !empty($options['no-install']);

        $composerFile = $targetPath . DIRECTORY_SEPARATOR . 'composer.json';
        $existingComposer = is_file($composerFile)
            ? json_decode((string) file_get_contents($composerFile), true, 512, JSON_THROW_ON_ERROR)
            : null;
        if ($existingComposer !== null && !isset($existingComposer['require']['bdevhub/bframework-php']) && !$force) {
            $this->error("Target directory already contains a composer.json: {$targetPath}");
            $this->line('Use --force to overwrite existing starter files.');
            return 1;
        }

        if (!is_dir($targetPath) && !mkdir($targetPath, 0775, true)) {
            $this->error("Unable to create target directory: {$targetPath}");
            return 1;
        }

        $targetReal = realpath($targetPath) ?: $targetPath;
        $frameworkRoot = realpath(dirname(__DIR__, 3)) ?: dirname(__DIR__, 3);

        if ($targetReal === $frameworkRoot) {
            $this->error('Target directory cannot be the BFramework core repository itself.');
            return 1;
        }

        $this->info("Creating BFramework application in: {$targetReal}");

        $directories = ['app', 'bootstrap', 'config', 'database', 'public', 'resources', 'routes'];
        if (!$force) {
            foreach (array_merge($directories, ['bframe', '.env.example']) as $entry) {
                if (file_exists($targetReal . DIRECTORY_SEPARATOR . $entry)) {
                    $this->error("Target already contains {$entry}. Use --force to overwrite starter files.");
                    return 1;
                }
            }
        }
        foreach ($directories as $dir) {
            $src = $frameworkRoot . DIRECTORY_SEPARATOR . $dir;
            $dst = $targetReal . DIRECTORY_SEPARATOR . $dir;
            if (is_dir($src)) {
                $this->copyDirectory($src, $dst);
            }
        }

        $this->prepareStorageDirectories($targetReal);
        $this->copyRootFiles($frameworkRoot, $targetReal);
        $this->writeEnvFiles($frameworkRoot, $targetReal);
        $this->writeComposerJson($frameworkRoot, $targetReal, $existingComposer);

        if (!$noInstall) {
            $this->line('');
            $this->info('Running composer install...');
            $exitCode = $this->runComposerInstall($targetReal);
            if ($exitCode !== 0) {
                $this->warn('composer install finished with warnings or errors. You can run it manually inside the project directory.');
                return $exitCode;
            }
        }

        $this->line('');
        $this->info('Application ready! Next steps:');
        if ($rawTarget !== '.') {
            $this->line("  cd \"{$targetReal}\"");
        }
        if ($noInstall) {
            $this->line('  composer install');
        }
        $this->line('  php bframe serve');

        return 0;
    }

    protected function resolveTargetPath(string $rawTarget): string
    {
        if ($rawTarget === '.' || $rawTarget === '') {
            return getcwd() ?: '.';
        }

        // Absolute path (Unix / or Windows C:\ or \\)
        if (
            str_starts_with($rawTarget, '/') ||
            str_starts_with($rawTarget, '\\') ||
            preg_match('/^[A-Za-z]:[\/\\\\]/', $rawTarget) === 1
        ) {
            return rtrim($rawTarget, '/\\');
        }

        $cwd = getcwd() ?: '.';
        return rtrim($cwd, '/\\') . DIRECTORY_SEPARATOR . ltrim($rawTarget, '/\\');
    }

    protected function copyDirectory(string $source, string $destination): void
    {
        if (!is_dir($destination)) {
            mkdir($destination, 0775, true);
        }

        $items = scandir($source);
        if ($items === false) {
            return;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $srcPath = $source . DIRECTORY_SEPARATOR . $item;
            $dstPath = $destination . DIRECTORY_SEPARATOR . $item;

            if (is_dir($srcPath)) {
                $this->copyDirectory($srcPath, $dstPath);
            } else {
                copy($srcPath, $dstPath);
            }
        }
    }

    protected function prepareStorageDirectories(string $targetRoot): void
    {
        $paths = [
            $targetRoot . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . 'views',
            $targetRoot . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'logs',
        ];

        foreach ($paths as $dir) {
            if (!is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
            $gitkeep = $dir . DIRECTORY_SEPARATOR . '.gitkeep';
            if (!is_file($gitkeep)) {
                file_put_contents($gitkeep, '');
            }
        }
    }

    protected function copyRootFiles(string $frameworkRoot, string $targetRoot): void
    {
        foreach (['bframe', '.gitignore'] as $file) {
            if ($file === '.gitignore' && is_file($targetRoot . DIRECTORY_SEPARATOR . $file)) {
                continue;
            }
            $src = $frameworkRoot . DIRECTORY_SEPARATOR . $file;
            if (is_file($src)) {
                copy($src, $targetRoot . DIRECTORY_SEPARATOR . $file);
            }
        }
    }

    protected function writeEnvFiles(string $frameworkRoot, string $targetRoot): void
    {
        $exampleSrc = $frameworkRoot . DIRECTORY_SEPARATOR . '.env.example';
        $content = is_file($exampleSrc) ? (string) file_get_contents($exampleSrc) : "APP_NAME=BFramework\n";

        $projectName = basename($targetRoot);
        $safeName = preg_match('/\s/', $projectName) === 1 ? "\"{$projectName}\"" : $projectName;
        $updated = (string) preg_replace('/^APP_NAME=.*$/m', "APP_NAME={$safeName}", $content);

        file_put_contents($targetRoot . DIRECTORY_SEPARATOR . '.env.example', $updated);
        if (!is_file($targetRoot . DIRECTORY_SEPARATOR . '.env')) {
            file_put_contents($targetRoot . DIRECTORY_SEPARATOR . '.env', $updated);
        }
    }

    protected function writeComposerJson(string $frameworkRoot, string $targetRoot, ?array $existing = null): void
    {
        if ($existing !== null) {
            $existing['require']['php'] ??= '^8.1';
            $existing['require']['bdevhub/bframework-php'] ??= '^1.0';
            $existing['autoload']['psr-4']['App\\'] = 'app/';
            $existing['scripts']['serve'] ??= 'php bframe serve';
            file_put_contents($targetRoot . DIRECTORY_SEPARATOR . 'composer.json',
                json_encode($existing, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL);
            return;
        }
        $slug = strtolower((string) preg_replace('/[^a-zA-Z0-9]+/', '-', basename($targetRoot)));
        $slug = trim($slug, '-') ?: 'app';

        $repoPath = $this->computeRelativePath($targetRoot, $frameworkRoot);

        $composer = [
            'name' => "app/{$slug}",
            'description' => 'Application built with BFramework-PHP',
            'type' => 'project',
            'repositories' => [
                [
                    'type' => 'path',
                    'url' => $repoPath,
                    'options' => [
                        'symlink' => true,
                    ],
                ],
            ],
            'require' => [
                'php' => '^8.1',
                'bdevhub/bframework-php' => '@dev',
            ],
            'autoload' => [
                'psr-4' => [
                    'App\\' => 'app/',
                ],
            ],
            'scripts' => [
                'serve' => 'php bframe serve',
            ],
        ];

        // Applications generated from an installed package should remain portable.
        if (class_exists(\Composer\InstalledVersions::class)
            && \Composer\InstalledVersions::isInstalled('bdevhub/bframework-php')
            && realpath((string) \Composer\InstalledVersions::getInstallPath('bdevhub/bframework-php')) === $frameworkRoot
            && \Composer\InstalledVersions::getRootPackage()['name'] !== 'bdevhub/bframework-php') {
            unset($composer['repositories']);
            $composer['require']['bdevhub/bframework-php'] = '^1.0';
        }

        $json = json_encode($composer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
        file_put_contents($targetRoot . DIRECTORY_SEPARATOR . 'composer.json', $json);
    }

    protected function computeRelativePath(string $from, string $to): string
    {
        $fromNorm = str_replace('\\', '/', rtrim($from, '/\\'));
        $toNorm = str_replace('\\', '/', rtrim($to, '/\\'));

        // Different Windows drive letters -> return forward-slash absolute path
        if (
            strlen($fromNorm) >= 2 && $fromNorm[1] === ':' &&
            strlen($toNorm) >= 2 && $toNorm[1] === ':' &&
            strtolower($fromNorm[0]) !== strtolower($toNorm[0])
        ) {
            return $toNorm;
        }

        $fromParts = explode('/', $fromNorm);
        $toParts = explode('/', $toNorm);

        while (!empty($fromParts) && !empty($toParts) && strtolower($fromParts[0]) === strtolower($toParts[0])) {
            array_shift($fromParts);
            array_shift($toParts);
        }

        $up = array_fill(0, count($fromParts), '..');
        return implode('/', array_merge($up, $toParts)) ?: '.';
    }

    protected function runComposerInstall(string $workingDir): int
    {
        $composerPhar = $this->findComposerPhar();
        if ($composerPhar !== null) {
            $cmd = [PHP_BINARY, $composerPhar, 'install', '--no-interaction', "--working-dir={$workingDir}"];
            $process = proc_open($cmd, [STDIN, STDOUT, STDERR], $pipes);
            if (is_resource($process)) {
                return proc_close($process);
            }
        }

        $escapedDir = escapeshellarg($workingDir);
        passthru("composer install --no-interaction --working-dir={$escapedDir}", $exitCode);
        return (int) $exitCode;
    }

    protected function findComposerPhar(): ?string
    {
        $pathEnv = getenv('PATH') ?: getenv('Path') ?: '';
        foreach (explode(PATH_SEPARATOR, $pathEnv) as $dir) {
            $dir = trim($dir, " \t\"");
            if ($dir === '') {
                continue;
            }
            $phar = $dir . DIRECTORY_SEPARATOR . 'composer.phar';
            if (is_file($phar)) {
                return $phar;
            }
        }
        return null;
    }
}
