<?php

declare(strict_types=1);

namespace BFramework\View;

use RuntimeException;

class ViewFactory
{
    /** @var array<string, mixed> */
    protected array $shared = [];

    /** @var array<string, string> */
    protected array $sections = [];

    /** @var string[] */
    protected array $sectionStack = [];

    protected ?string $extendedLayout = null;

    public function __construct(
        protected string $viewsPath,
        protected BladeCompiler $compiler
    ) {
        $this->viewsPath = rtrim($viewsPath, '/\\');
    }

    public function getCompiler(): BladeCompiler
    {
        return $this->compiler;
    }

    public function share(string $key, mixed $value): void
    {
        $this->shared[$key] = $value;
    }

    public function exists(string $view): bool
    {
        return $this->resolveViewPath($view) !== null;
    }

    /**
     * Render a view with optional data.
     *
     * @param array<string, mixed> $data
     */
    public function make(string $view, array $data = []): string
    {
        $previousLayout = $this->extendedLayout;
        $this->extendedLayout = null;

        $content = $this->renderFile($view, array_merge($this->shared, $data));

        if ($this->extendedLayout !== null) {
            $layout = $this->extendedLayout;
            $this->extendedLayout = null;
            $content = $this->make($layout, $data);
        }

        $this->extendedLayout = $previousLayout;

        return $content;
    }

    /**
     * Used internally by @include directive.
     *
     * @param array<string, mixed> $extraData
     * @param array<string, mixed> $parentVars
     */
    public function includeView(string $view, array $extraData = [], array $parentVars = []): string
    {
        unset(
            $parentVars['__env'],
            $parentVars['__compiledPath'],
            $parentVars['__data'],
            $extraData['__env'],
            $extraData['__compiledPath'],
            $extraData['__data']
        );
        return $this->renderFile($view, array_merge($this->shared, $parentVars, $extraData));
    }

    public function extend(string $layout): void
    {
        $this->extendedLayout = $layout;
    }

    public function startSection(string $name, ?string $content = null): void
    {
        if ($content !== null) {
            $this->sections[$name] = $content;
            return;
        }

        $this->sectionStack[] = $name;
        ob_start();
    }

    public function endSection(): void
    {
        if (empty($this->sectionStack)) {
            throw new RuntimeException('Cannot end a section without first starting one.');
        }

        $name = array_pop($this->sectionStack);
        $this->sections[$name] = (string) ob_get_clean();
    }

    public function yieldContent(string $name, string $default = ''): string
    {
        return $this->sections[$name] ?? $default;
    }

    /**
     * @param array<string, mixed> $__data
     */
    protected function renderFile(string $view, array $__data): string
    {
        $viewFile = $this->resolveViewPath($view);
        if ($viewFile === null) {
            throw new RuntimeException("View [{$view}] not found in [{$this->viewsPath}].");
        }

        $__compiledPath = str_ends_with($viewFile, '.blade.php')
            ? $this->compiler->compile($viewFile)
            : $viewFile;

        $__env = $this;
        extract($__data, EXTR_SKIP);

        ob_start();
        try {
            include $__compiledPath;
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }

        return (string) ob_get_clean();
    }

    protected function resolveViewPath(string $view): ?string
    {
        $relative = str_replace('.', DIRECTORY_SEPARATOR, $view);

        $bladePath = $this->viewsPath . DIRECTORY_SEPARATOR . $relative . '.blade.php';
        if (is_file($bladePath)) {
            return $bladePath;
        }

        $phpPath = $this->viewsPath . DIRECTORY_SEPARATOR . $relative . '.php';
        if (is_file($phpPath)) {
            return $phpPath;
        }

        return null;
    }
}
