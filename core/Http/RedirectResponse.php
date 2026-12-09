<?php

declare(strict_types=1);

namespace BFramework\Http;

use BFramework\Foundation\Application;
use BFramework\Routing\Router;
use BFramework\Session\Session;

class RedirectResponse extends Response
{
    public function __construct(string $url, int $status = 302, array $headers = [])
    {
        $headers['Location'] = $url;
        parent::__construct('', $status, $headers);
    }

    public function with(string $key, mixed $value): static
    {
        $session = $this->session();
        if ($session !== null) {
            $session->flash($key, $value);
        }
        return $this;
    }

    /**
     * @param array<string, string[]> $errors
     */
    public function withErrors(array $errors): static
    {
        $session = $this->session();
        if ($session !== null) {
            $session->flash('errors', $errors);
        }
        return $this;
    }

    /**
     * @param array<string, mixed> $input
     */
    public function withInput(array $input): static
    {
        $session = $this->session();
        if ($session !== null) {
            $session->flashInput($input);
        }
        return $this;
    }

    /**
     * @param array<string, mixed> $params
     */
    public static function toRoute(string $name, array $params = [], int $status = 302): self
    {
        $app = Application::getInstance();
        if ($app === null) {
            return new self('/', $status);
        }
        /** @var Router $router */
        $router = $app->make('router');
        return new self($router->route($name, $params), $status);
    }

    protected function session(): ?Session
    {
        $app = Application::getInstance();
        return $app?->make('session');
    }
}
