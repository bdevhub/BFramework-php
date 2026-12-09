<?php

declare(strict_types=1);

namespace BFramework\Http;

use BFramework\Exceptions\ValidationException;
use BFramework\Validation\Validator;

class Request
{
    /** @var array<string, mixed> */
    protected array $query;

    /** @var array<string, mixed> */
    protected array $body;

    /** @var array<string, mixed> */
    protected array $files;

    /** @var array<string, mixed> */
    protected array $server;

    /** @var array<string, mixed> */
    protected array $cookies;

    /** @var array<string, string> */
    protected array $headers;

    protected string $rawContent;

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $body
     * @param array<string, mixed> $files
     * @param array<string, mixed> $server
     * @param array<string, mixed> $cookies
     */
    public function __construct(
        array $query = [],
        array $body = [],
        array $files = [],
        array $server = [],
        array $cookies = [],
        string $rawContent = ''
    ) {
        $this->query = $query;
        $this->files = $files;
        $this->server = $server;
        $this->cookies = $cookies;
        $this->rawContent = $rawContent;
        $this->headers = $this->extractHeaders($server);

        if (empty($body) && $rawContent !== '' && $this->isJson()) {
            $decoded = json_decode($rawContent, true);
            $this->body = is_array($decoded) ? $decoded : [];
        } else {
            $this->body = $body;
        }
    }

    public static function capture(): self
    {
        $rawContent = file_get_contents('php://input') ?: '';
        return new self($_GET, $_POST, $_FILES, $_SERVER, $_COOKIE, $rawContent);
    }

    /**
     * Create a synthetic request (useful for testing).
     *
     * @param array<string, mixed> $params
     * @param array<string, string> $headers
     */
    public static function create(
        string $uri,
        string $method = 'GET',
        array $params = [],
        array $headers = [],
        string $rawContent = ''
    ): self {
        $method = strtoupper($method);
        $parsed = parse_url($uri);
        $path = $parsed['path'] ?? '/';
        $query = [];

        if (isset($parsed['query'])) {
            parse_str($parsed['query'], $query);
        }

        $body = [];
        if ($method === 'GET') {
            $query = array_merge($query, $params);
        } else {
            $body = $params;
        }

        $server = [
            'REQUEST_METHOD' => $method,
            'REQUEST_URI' => $path . (!empty($query) ? '?' . http_build_query($query) : ''),
            'SERVER_NAME' => 'localhost',
            'SERVER_PORT' => '80',
            'REMOTE_ADDR' => '127.0.0.1',
        ];

        foreach ($headers as $key => $value) {
            $normalized = strtoupper(str_replace('-', '_', $key));
            if (in_array($normalized, ['CONTENT_TYPE', 'CONTENT_LENGTH'], true)) {
                $server[$normalized] = $value;
            } else {
                $server['HTTP_' . $normalized] = $value;
            }
        }

        return new self($query, $body, [], $server, [], $rawContent);
    }

    /**
     * @param array<string, mixed> $server
     * @return array<string, string>
     */
    protected function extractHeaders(array $server): array
    {
        $headers = [];
        foreach ($server as $key => $value) {
            if (!is_string($key) || !is_scalar($value)) {
                continue;
            }
            if (str_starts_with($key, 'HTTP_')) {
                $name = strtolower(str_replace('_', '-', substr($key, 5)));
                $headers[$name] = (string) $value;
            } elseif (in_array($key, ['CONTENT_TYPE', 'CONTENT_LENGTH'], true)) {
                $name = strtolower(str_replace('_', '-', $key));
                $headers[$name] = (string) $value;
            }
        }
        return $headers;
    }

    public function method(): string
    {
        $method = strtoupper((string) ($this->server['REQUEST_METHOD'] ?? 'GET'));

        if ($method === 'POST') {
            $override = $this->body['_method'] ?? $this->header('x-http-method-override');
            if (is_string($override) && in_array(strtoupper($override), ['PUT', 'PATCH', 'DELETE'], true)) {
                return strtoupper($override);
            }
        }

        return $method;
    }

    public function isMethod(string $method): bool
    {
        return $this->method() === strtoupper($method);
    }

    public function uri(): string
    {
        return (string) ($this->server['REQUEST_URI'] ?? '/');
    }

    public function path(): string
    {
        $path = parse_url($this->uri(), PHP_URL_PATH);
        $path = is_string($path) ? $path : '/';
        $normalized = '/' . trim($path, '/');
        return $normalized === '' ? '/' : $normalized;
    }

    public function header(string $key, ?string $default = null): ?string
    {
        return $this->headers[strtolower($key)] ?? $default;
    }

    /**
     * @return array<string, string>
     */
    public function headers(): array
    {
        return $this->headers;
    }

    public function isJson(): bool
    {
        $contentType = $this->header('content-type', '');
        return str_contains(strtolower((string) $contentType), 'application/json');
    }

    public function expectsJson(): bool
    {
        $accept = strtolower((string) $this->header('accept', ''));
        return str_contains($accept, 'application/json')
            || $this->isJson()
            || str_starts_with($this->path(), '/api');
    }

    public function query(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return $this->query;
        }
        return $this->query[$key] ?? $default;
    }

    public function post(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return $this->body;
        }
        return $this->body[$key] ?? $default;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $this->body)) {
            return $this->body[$key];
        }
        if (array_key_exists($key, $this->query)) {
            return $this->query[$key];
        }
        return $default;
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return array_merge($this->query, $this->body);
    }

    /**
     * @param string[] $keys
     * @return array<string, mixed>
     */
    public function only(array $keys): array
    {
        $all = $this->all();
        $result = [];
        foreach ($keys as $key) {
            if (array_key_exists($key, $all)) {
                $result[$key] = $all[$key];
            }
        }
        return $result;
    }

    /**
     * @param string[] $keys
     * @return array<string, mixed>
     */
    public function except(array $keys): array
    {
        $all = $this->all();
        foreach ($keys as $key) {
            unset($all[$key]);
        }
        return $all;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->all());
    }

    public function file(string $key): mixed
    {
        return $this->files[$key] ?? null;
    }

    public function cookie(string $key, mixed $default = null): mixed
    {
        return $this->cookies[$key] ?? $default;
    }

    public function ip(): string
    {
        return (string) ($this->server['REMOTE_ADDR'] ?? '127.0.0.1');
    }

    public function referer(string $default = '/'): string
    {
        return $this->header('referer', $default) ?? $default;
    }

    /**
     * Validate request input against rules and return validated data.
     *
     * @param array<string, string|array<int, string>> $rules
     * @param array<string, string> $messages
     * @return array<string, mixed>
     * @throws ValidationException
     */
    public function validate(array $rules, array $messages = []): array
    {
        $validator = Validator::make($this->all(), $rules, $messages);
        if ($validator->fails()) {
            throw new ValidationException($validator->errors(), $this->except(['password', 'password_confirmation', '_token']));
        }
        return $validator->validated();
    }
}
