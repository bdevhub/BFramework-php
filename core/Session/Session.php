<?php

declare(strict_types=1);

namespace BFramework\Session;

class Session
{
    protected bool $started = false;

    /** @var array<string, mixed> In-memory fallback for CLI/testing */
    protected array $memoryStore = [];

    protected bool $useMemory = false;

    public function __construct()
    {
        $this->useMemory = PHP_SAPI === 'cli';
    }

    public function start(): void
    {
        if ($this->started) {
            return;
        }

        if (!$this->useMemory) {
            if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
                session_start([
                    'cookie_httponly' => true,
                    'cookie_samesite' => 'Lax',
                ]);
            }
        }

        $this->started = true;

        if (!$this->has('_token')) {
            $this->regenerateToken();
        }
    }

    public function isStarted(): bool
    {
        return $this->started;
    }

    /**
     * @return array<string, mixed>
     */
    protected function &store(): array
    {
        if ($this->useMemory) {
            return $this->memoryStore;
        }
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            $this->start();
        }
        return $_SESSION;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $store = &$this->store();
        return $store[$key] ?? $default;
    }

    public function put(string $key, mixed $value): void
    {
        $store = &$this->store();
        $store[$key] = $value;
    }

    public function has(string $key): bool
    {
        $store = &$this->store();
        return array_key_exists($key, $store);
    }

    public function forget(string $key): void
    {
        $store = &$this->store();
        unset($store[$key]);
    }

    public function flush(): void
    {
        $store = &$this->store();
        $store = [];
    }

    public function regenerate(): void
    {
        if (!$this->useMemory && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public function flash(string $key, mixed $value): void
    {
        $store = &$this->store();
        $store['_flash']['new'][$key] = $value;
    }

    public function getFlash(string $key, mixed $default = null): mixed
    {
        $store = &$this->store();
        if (isset($store['_flash']['old']) && array_key_exists($key, $store['_flash']['old'])) {
            return $store['_flash']['old'][$key];
        }
        if (isset($store['_flash']['new']) && array_key_exists($key, $store['_flash']['new'])) {
            return $store['_flash']['new'][$key];
        }
        return $default;
    }

    public function hasFlash(string $key): bool
    {
        $sentinel = new \stdClass();
        return $this->getFlash($key, $sentinel) !== $sentinel;
    }

    /**
     * @param array<string, mixed> $input
     */
    public function flashInput(array $input): void
    {
        $this->flash('_old_input', $input);
    }

    public function old(string $key, mixed $default = ''): mixed
    {
        $old = $this->getFlash('_old_input', []);
        return is_array($old) ? ($old[$key] ?? $default) : $default;
    }

    /**
     * Move newly flashed data to old so it is available for the next request, and drop expired old data.
     */
    public function ageFlashData(): void
    {
        $store = &$this->store();
        $store['_flash']['old'] = $store['_flash']['new'] ?? [];
        $store['_flash']['new'] = [];
    }

    public function token(): string
    {
        if (!$this->has('_token')) {
            $this->regenerateToken();
        }
        return (string) $this->get('_token');
    }

    public function regenerateToken(): string
    {
        $token = bin2hex(random_bytes(32));
        $this->put('_token', $token);
        return $token;
    }

    public function verifyToken(?string $token): bool
    {
        if ($token === null || $token === '') {
            return false;
        }
        return hash_equals($this->token(), $token);
    }
}
