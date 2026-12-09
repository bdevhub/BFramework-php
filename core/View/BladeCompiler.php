<?php

declare(strict_types=1);

namespace BFramework\View;

class BladeCompiler
{
    public function __construct(protected string $cachePath)
    {
    }

    public function getCachePath(): string
    {
        return $this->cachePath;
    }

    public function getCompiledPath(string $viewFile): string
    {
        return rtrim($this->cachePath, '/\\') . DIRECTORY_SEPARATOR . md5($viewFile) . '.php';
    }

    public function isExpired(string $viewFile): bool
    {
        $compiled = $this->getCompiledPath($viewFile);
        if (!is_file($compiled)) {
            return true;
        }
        return filemtime($viewFile) >= filemtime($compiled);
    }

    public function compile(string $viewFile): string
    {
        if (!is_dir($this->cachePath)) {
            mkdir($this->cachePath, 0775, true);
        }

        $compiledPath = $this->getCompiledPath($viewFile);

        if ($this->isExpired($viewFile)) {
            $contents = file_get_contents($viewFile);
            $compiled = $this->compileString($contents === false ? '' : $contents);
            file_put_contents($compiledPath, $compiled, LOCK_EX);
        }

        return $compiledPath;
    }

    public function compileString(string $template): string
    {
        // 1. Strip Blade comments {{-- ... --}}
        $template = (string) preg_replace('/\{\{--.*?--\}\}/s', '', $template);

        // 2. Raw PHP blocks @php ... @endphp
        $template = (string) preg_replace('/@php\b(.*?)@endphp\b/s', '<?php$1?>', $template);

        // 3. Raw echo {!! $var !!}
        $template = (string) preg_replace('/\{!!\s*(.+?)\s*!!\}/s', '<?php echo $1; ?>', $template);

        // 4. Escaped echo {{ $var }}
        $template = (string) preg_replace(
            '/\{\{\s*(.+?)\s*\}\}/s',
            '<?php echo htmlspecialchars((string) (($1) ?? \'\'), ENT_QUOTES, \'UTF-8\'); ?>',
            $template
        );

        // 5. Layout & Section directives
        $template = $this->replaceDirectiveWithArgs($template, 'extends', fn (string $args) => "<?php \$__env->extend{$args}; ?>");
        $template = $this->replaceDirectiveWithArgs($template, 'section', fn (string $args) => "<?php \$__env->startSection{$args}; ?>");
        $template = (string) preg_replace('/@endsection\b/', '<?php $__env->endSection(); ?>', $template);
        $template = $this->replaceDirectiveWithArgs($template, 'yield', fn (string $args) => "<?php echo \$__env->yieldContent{$args}; ?>");
        $template = $this->replaceDirectiveWithArgs(
            $template,
            'include',
            function (string $args): string {
                $inner = trim(substr($args, 1, -1));
                return "<?php echo \$__env->includeView({$inner}, get_defined_vars()); ?>";
            }
        );

        // 6. Form & Security directives
        $template = (string) preg_replace('/@csrf\b/', '<?php echo csrf_field(); ?>', $template);
        $template = $this->replaceDirectiveWithArgs($template, 'method', fn (string $args) => "<?php echo method_field{$args}; ?>");

        // 7. Auth & Guest directives
        $template = (string) preg_replace('/@auth\b/', '<?php if (auth()->check()): ?>', $template);
        $template = (string) preg_replace('/@endauth\b/', '<?php endif; ?>', $template);
        $template = (string) preg_replace('/@guest\b/', '<?php if (auth()->guest()): ?>', $template);
        $template = (string) preg_replace('/@endguest\b/', '<?php endif; ?>', $template);

        // 8. Validation @error('field') ... @enderror
        $template = $this->replaceDirectiveWithArgs(
            $template,
            'error',
            function (string $args): string {
                $field = trim(substr($args, 1, -1));
                return "<?php \$__errors = session()->getFlash('errors', []); if (!empty(\$__errors[{$field}])): \$message = \$__errors[{$field}][0]; ?>";
            }
        );
        $template = (string) preg_replace('/@enderror\b/', '<?php unset($message); endif; ?>', $template);

        // 9. Control structures (with nested parentheses support)
        $template = $this->replaceDirectiveWithArgs($template, 'if', fn (string $args) => "<?php if {$args}: ?>");
        $template = $this->replaceDirectiveWithArgs($template, 'elseif', fn (string $args) => "<?php elseif {$args}: ?>");
        $template = (string) preg_replace('/@else\b/', '<?php else: ?>', $template);
        $template = (string) preg_replace('/@endif\b/', '<?php endif; ?>', $template);

        $template = $this->replaceDirectiveWithArgs($template, 'unless', fn (string $args) => "<?php if (!{$args}): ?>");
        $template = (string) preg_replace('/@endunless\b/', '<?php endif; ?>', $template);

        $template = $this->replaceDirectiveWithArgs($template, 'isset', fn (string $args) => "<?php if (isset{$args}): ?>");
        $template = (string) preg_replace('/@endisset\b/', '<?php endif; ?>', $template);

        $template = $this->replaceDirectiveWithArgs($template, 'empty', fn (string $args) => "<?php if (empty{$args}): ?>");
        $template = (string) preg_replace('/@endempty\b/', '<?php endif; ?>', $template);

        $template = $this->replaceDirectiveWithArgs($template, 'foreach', fn (string $args) => "<?php foreach {$args}: ?>");
        $template = (string) preg_replace('/@endforeach\b/', '<?php endforeach; ?>', $template);

        $template = $this->replaceDirectiveWithArgs($template, 'for', fn (string $args) => "<?php for {$args}: ?>");
        $template = (string) preg_replace('/@endfor\b/', '<?php endfor; ?>', $template);

        $template = $this->replaceDirectiveWithArgs($template, 'while', fn (string $args) => "<?php while {$args}: ?>");
        $template = (string) preg_replace('/@endwhile\b/', '<?php endwhile; ?>', $template);

        return $template;
    }

    /**
     * Match `@directive(...)` supporting arbitrary nested parentheses.
     */
    protected function replaceDirectiveWithArgs(string $template, string $directive, callable $replacer): string
    {
        $pattern = '/@' . preg_quote($directive, '/') . '\s*(\((?:[^()]+|(?1))*\))/';
        return (string) preg_replace_callback(
            $pattern,
            fn (array $matches) => $replacer($matches[1]),
            $template
        );
    }

    public function clearCache(): int
    {
        if (!is_dir($this->cachePath)) {
            return 0;
        }

        $files = glob(rtrim($this->cachePath, '/\\') . DIRECTORY_SEPARATOR . '*.php') ?: [];
        $count = 0;
        foreach ($files as $file) {
            if (is_file($file) && unlink($file)) {
                $count++;
            }
        }
        return $count;
    }
}
