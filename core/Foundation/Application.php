<?php

declare(strict_types=1);

namespace BFramework\Foundation;

use BFramework\Auth\Auth;
use BFramework\Container\Container;
use BFramework\Database\Connection;
use BFramework\Database\Model;
use BFramework\Database\Schema\Schema;
use BFramework\Exceptions\Handler;
use BFramework\Http\Kernel;
use BFramework\Routing\Router;
use BFramework\Session\Session;
use BFramework\Support\Facades\Facade;
use BFramework\View\BladeCompiler;
use BFramework\View\ViewFactory;

class Application extends Container
{
    public const VERSION = '1.0.1';

    protected static ?Application $instance = null;

    protected string $basePath;

    /** @var ServiceProvider[] */
    protected array $providers = [];

    protected bool $booted = false;

    public function __construct(string $basePath)
    {
        $this->basePath = rtrim($basePath, '/\\');

        static::$instance = $this;
        $this->instance(self::class, $this);
        $this->instance(Container::class, $this);
        $this->alias(self::class, 'app');

        Facade::setFacadeApplication($this);

        Env::load($this->basePath('.env'));

        $this->registerCoreBindings();
        $this->loadConfiguration();
    }

    public static function getInstance(): ?self
    {
        return static::$instance;
    }

    public function version(): string
    {
        return self::VERSION;
    }

    public function basePath(string $path = ''): string
    {
        return $this->joinPath($this->basePath, $path);
    }

    public function configPath(string $path = ''): string
    {
        return $this->joinPath($this->basePath('config'), $path);
    }

    public function storagePath(string $path = ''): string
    {
        return $this->joinPath($this->basePath('storage'), $path);
    }

    public function resourcePath(string $path = ''): string
    {
        return $this->joinPath($this->basePath('resources'), $path);
    }

    public function databasePath(string $path = ''): string
    {
        return $this->joinPath($this->basePath('database'), $path);
    }

    public function routesPath(string $path = ''): string
    {
        return $this->joinPath($this->basePath('routes'), $path);
    }

    public function publicPath(string $path = ''): string
    {
        return $this->joinPath($this->basePath('public'), $path);
    }

    protected function joinPath(string $base, string $path): string
    {
        if ($path === '') {
            return $base;
        }
        return $base . DIRECTORY_SEPARATOR . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path), DIRECTORY_SEPARATOR);
    }

    protected function registerCoreBindings(): void
    {
        $this->singleton('config', fn () => new Config());
        $this->alias('config', Config::class);

        $this->singleton('session', fn () => new Session());
        $this->alias('session', Session::class);

        $this->singleton('router', fn (Application $app) => new Router($app));
        $this->alias('router', Router::class);

        $this->singleton('db', function (Application $app) {
            $config = $app->make('config');
            $default = (string) $config->get('database.default', 'none');
            if ($default === 'none') {
                throw new \RuntimeException('Database is not configured. Set DB_CONNECTION and database credentials in .env before using database features.');
            }
            $connectionConfig = (array) $config->get("database.connections.{$default}", []);
            return new Connection($connectionConfig);
        });
        $this->alias('db', Connection::class);

        $this->singleton('view', function (Application $app) {
            $config = $app->make('config');
            $viewsPath = (string) $config->get('view.path', $app->resourcePath('views'));
            $cachePath = (string) $config->get('view.compiled', $app->storagePath('cache/views'));
            return new ViewFactory($viewsPath, new BladeCompiler($cachePath));
        });
        $this->alias('view', ViewFactory::class);

        $this->singleton('auth', fn (Application $app) => new Auth($app->make('session')));
        $this->alias('auth', Auth::class);

        $this->singleton(Handler::class, fn (Application $app) => new Handler($app));
        $this->singleton(Kernel::class, fn (Application $app) => new Kernel($app, $app->make(Router::class)));
    }

    protected function loadConfiguration(): void
    {
        /** @var Config $config */
        $config = $this->make('config');
        $config->loadDirectory($this->configPath());

        $timezone = (string) $config->get('app.timezone', 'UTC');
        if ($timezone !== '') {
            date_default_timezone_set($timezone);
        }

        // Wire static ORM/Schema connection resolver lazily
        Model::setConnectionResolver(fn () => $this->make('db'));
        Schema::setConnectionResolver(fn () => $this->make('db'));
    }

    /**
     * @param class-string<ServiceProvider> $providerClass
     */
    public function register(string $providerClass): ServiceProvider
    {
        $provider = new $providerClass($this);
        $provider->register();
        $this->providers[] = $provider;

        if ($this->booted) {
            $provider->boot();
        }

        return $provider;
    }

    public function boot(): void
    {
        if ($this->booted) {
            return;
        }

        foreach ($this->providers as $provider) {
            $provider->boot();
        }

        $this->booted = true;
    }

    public function isDebug(): bool
    {
        return (bool) $this->make('config')->get('app.debug', false);
    }

    public function environment(): string
    {
        return (string) $this->make('config')->get('app.env', 'production');
    }
}
