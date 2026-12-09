<?php

declare(strict_types=1);

namespace BFramework\Routing;

use Closure;

class Route
{
    /** @var string[] */
    protected array $methods;

    protected string $uri;

    /** @var Closure|array{0: class-string, 1: string}|string */
    protected Closure|array|string $action;

    protected ?string $name = null;

    /** @var string[] */
    protected array $middleware = [];

    protected string $compiledRegex;

    /**
     * @param string[] $methods
     * @param Closure|array{0: class-string, 1: string}|string $action
     * @param string[] $middleware
     */
    public function __construct(
        array $methods,
        string $uri,
        Closure|array|string $action,
        array $middleware = [],
        ?string $name = null
    ) {
        $this->methods = array_map('strtoupper', $methods);
        $this->uri = $this->normalizeUri($uri);
        $this->action = $action;
        $this->middleware = $middleware;
        $this->name = $name;
        $this->compiledRegex = $this->compileRegex($this->uri);
    }

    protected function normalizeUri(string $uri): string
    {
        $trimmed = '/' . trim($uri, '/');
        return $trimmed === '' ? '/' : $trimmed;
    }

    protected function compileRegex(string $uri): string
    {
        // Support optional params like /{slug?} and required params like /{id}
        $pattern = preg_replace_callback(
            '#\/\{([a-zA-Z_][a-zA-Z0-9_]*)\?\}#',
            fn (array $m) => '(?:/(?P<' . $m[1] . '>[^/]+))?',
            $uri
        );

        $pattern = preg_replace_callback(
            '#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#',
            fn (array $m) => '(?P<' . $m[1] . '>[^/]+)',
            (string) $pattern
        );

        return '#^' . $pattern . '$#';
    }

    /**
     * @return array<string, string>|null
     */
    public function matches(string $method, string $path): ?array
    {
        $method = strtoupper($method);
        if (!in_array($method, $this->methods, true) && !in_array('ANY', $this->methods, true)) {
            if (!($method === 'HEAD' && in_array('GET', $this->methods, true))) {
                return null;
            }
        }

        if (preg_match($this->compiledRegex, $path, $matches) !== 1) {
            return null;
        }

        $params = [];
        foreach ($matches as $key => $value) {
            if (is_string($key) && $value !== '') {
                $params[$key] = rawurldecode($value);
            }
        }

        return $params;
    }

    public function name(string $name): static
    {
        $this->name = $this->name ? $this->name . $name : $name;
        return $this;
    }

    public function setName(?string $name): static
    {
        $this->name = $name;
        return $this;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    /**
     * @param string|string[] $middleware
     */
    public function middleware(string|array $middleware): static
    {
        $list = is_array($middleware) ? $middleware : [$middleware];
        $this->middleware = array_values(array_unique(array_merge($this->middleware, $list)));
        return $this;
    }

    /**
     * @return string[]
     */
    public function getMiddleware(): array
    {
        return $this->middleware;
    }

    /**
     * @return string[]
     */
    public function getMethods(): array
    {
        return $this->methods;
    }

    public function getUri(): string
    {
        return $this->uri;
    }

    /**
     * @return Closure|array{0: class-string, 1: string}|string
     */
    public function getAction(): Closure|array|string
    {
        return $this->action;
    }

    public function getActionName(): string
    {
        if ($this->action instanceof Closure) {
            return 'Closure';
        }
        if (is_array($this->action)) {
            return $this->action[0] . '@' . $this->action[1];
        }
        return $this->action;
    }

    /**
     * Generate a concrete URL from this route's URI template.
     *
     * @param array<string, mixed> $params
     */
    public function buildUrl(array $params = []): string
    {
        $url = preg_replace_callback(
            '#\/?\{([a-zA-Z_][a-zA-Z0-9_]*)(\?)?\}#',
            function (array $matches) use (&$params): string {
                $key = $matches[1];
                $optional = isset($matches[2]) && $matches[2] === '?';
                $leadingSlash = str_starts_with($matches[0], '/') ? '/' : '';

                if (array_key_exists($key, $params)) {
                    $value = rawurlencode((string) $params[$key]);
                    unset($params[$key]);
                    return $leadingSlash . $value;
                }

                if ($optional) {
                    return '';
                }

                throw new \InvalidArgumentException("Missing required parameter [{$key}] for route [{$this->name}].");
            },
            $this->uri
        );

        $url = (string) $url;
        if ($url === '') {
            $url = '/';
        }

        if (!empty($params)) {
            $url .= '?' . http_build_query($params);
        }

        return $url;
    }
}
