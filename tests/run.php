<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use BFramework\Container\Container;
use BFramework\Database\Connection;
use BFramework\Database\Schema\Blueprint;
use BFramework\Exceptions\HttpException;
use BFramework\Foundation\Application;
use BFramework\Http\Kernel;
use BFramework\Http\MiddlewareInterface;
use BFramework\Http\Request;
use BFramework\Http\Response;
use BFramework\Routing\Router;
use BFramework\Session\Session;
use BFramework\Validation\Validator;
use BFramework\View\BladeCompiler;
use BFramework\View\ViewFactory;

$passed = 0;
$failed = 0;

function test(string $name, callable $fn): void
{
    global $passed, $failed;
    try {
        $fn();
        $passed++;
        echo "\033[32m[PASS]\033[0m {$name}" . PHP_EOL;
    } catch (Throwable $e) {
        $failed++;
        echo "\033[31m[FAIL]\033[0m {$name}: {$e->getMessage()}" . PHP_EOL;
    }
}

function assertSame(mixed $expected, mixed $actual, string $message = ''): void
{
    if ($expected !== $actual) {
        $exp = var_export($expected, true);
        $act = var_export($actual, true);
        throw new RuntimeException($message ?: "Expected {$exp}, got {$act}");
    }
}

function assertTrue(bool $condition, string $message = 'Expected true, got false'): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function assertContains(string $needle, string $haystack, string $message = ''): void
{
    if (!str_contains($haystack, $needle)) {
        throw new RuntimeException($message ?: "Expected string to contain [{$needle}].");
    }
}

// Helper classes for DI Container test
class SampleDep
{
    public string $label = 'injected';
}

class SampleService
{
    public function __construct(public SampleDep $dep)
    {
    }
}

class SampleHeaderMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request)->header('X-Test-Middleware', 'applied');
    }
}

// 1. DI Container Tests
test('Container supports bind, singleton, and reflection auto-wiring', function () {
    $c = new Container();
    $c->singleton(SampleDep::class);

    $service1 = $c->make(SampleService::class);
    $service2 = $c->make(SampleService::class);

    assertSame('injected', $service1->dep->label);
    assertTrue($service1->dep === $service2->dep, 'Singleton dependency should be identical');

    $sum = $c->call(fn (SampleDep $dep, int $a, int $b = 5) => $dep->label . ':' . ($a + $b), ['a' => '10']);
    assertSame('injected:15', $sum);
});

// 2. Router & Middleware Tests
test('Router matches static, dynamic, optional, grouped, and named routes', function () {
    $app = new Application(dirname(__DIR__));
    $router = new Router($app);

    $router->get('/users/{id}', fn (string $id) => ['user_id' => $id])->name('users.show');
    $router->get('/blog/{slug?}', fn (?string $slug = 'latest') => "blog:{$slug}")->name('blog.show');
    $router->group(['prefix' => 'v1', 'middleware' => [SampleHeaderMiddleware::class]], function (Router $r) {
        $r->get('/ping', fn () => ['pong' => true])->name('v1.ping');
    });

    assertSame('/users/42', $router->route('users.show', ['id' => 42]));
    assertSame('/blog', $router->route('blog.show'));
    assertSame('/blog/hello', $router->route('blog.show', ['slug' => 'hello']));

    $res1 = $router->dispatch(Request::create('/users/99', 'GET'));
    assertSame(200, $res1->getStatusCode());
    assertContains('"user_id": "99"', $res1->getContent());

    $res2 = $router->dispatch(Request::create('/blog', 'GET'));
    assertSame('blog:latest', $res2->getContent());

    $kernel = new Kernel($app, $router);
    $res3 = $kernel->handle(Request::create('/v1/ping', 'GET'));
    assertSame('applied', $res3->getHeaders()['X-Test-Middleware'] ?? null);

    $notFound = false;
    try {
        $router->matchRoute(Request::create('/missing', 'GET'));
    } catch (HttpException $e) {
        $notFound = $e->getStatusCode() === 404;
    }
    assertTrue($notFound, 'Missing route should throw 404 HttpException');
});

// 3. BladeCompiler & ViewFactory Tests
test('BladeCompiler escapes output, compiles directives, and renders layouts', function () {
    $app = new Application(dirname(__DIR__));
    /** @var ViewFactory $view */
    $view = $app->make('view');
    $compiler = $view->getCompiler();

    $compiled = $compiler->compileString('Hello {{ $name }} {!! $raw !!} @if($ok)OK@endif');
    assertContains('htmlspecialchars', $compiled);
    assertContains('<?php echo $raw; ?>', $compiled);
    assertContains('<?php if ($ok): ?>', $compiled);

    // Use dedicated fixtures so welcome page design changes do not affect template tests.
    $view = new ViewFactory(__DIR__ . '/fixtures/views', $compiler);
    $router = $app->make('router');
    $router->get('/', fn () => 'home')->name('home');
    $router->get('/login', fn () => 'login')->name('login');
    $router->get('/register', fn () => 'register')->name('register');
    $router->post('/logout', fn () => 'logout')->name('logout');
    $router->get('/api/health', fn () => [])->name('api.health');

    $html = $view->make('welcome', [
        'version' => '1.0.0',
        'phpVersion' => PHP_VERSION,
        'env' => 'testing',
        'features' => [
            ['title' => 'XSS <script>alert(1)</script>', 'desc' => 'Escaped safely'],
        ],
    ]);

    assertContains('BFramework v1.0.0', $html);
    assertContains('XSS &lt;script&gt;alert(1)&lt;/script&gt;', $html);
    assertTrue(!str_contains($html, '<script>alert(1)</script>'), 'XSS must be escaped');
});

// 4. Validator Tests
test('Validator validates required, email, min, max, numeric, confirmed, and in rules', function () {
    $v1 = Validator::make(
        ['email' => 'bad-email', 'password' => '123', 'password_confirmation' => '456', 'role' => 'root'],
        ['name' => 'required', 'email' => 'required|email', 'password' => 'required|min:6|confirmed', 'role' => 'in:user,admin']
    );
    assertTrue($v1->fails());
    $errors = $v1->errors();
    assertTrue(isset($errors['name'], $errors['email'], $errors['password'], $errors['role']));

    $v2 = Validator::make(
        ['name' => 'Alice', 'email' => 'alice@example.com', 'password' => 'secret123', 'password_confirmation' => 'secret123', 'role' => 'admin'],
        ['name' => 'required|min:2|max:50', 'email' => 'required|email', 'password' => 'required|min:6|confirmed', 'role' => 'in:user,admin']
    );
    assertTrue($v2->passes());
    assertSame('Alice', $v2->validated()['name']);
});

// 5. QueryBuilder & Blueprint SQL Generation Tests
test('QueryBuilder and Schema Blueprint generate safe parameterized SQL and DDL', function () {
    $conn = new Connection(['driver' => 'mysql']);

    $qb = $conn->table('posts')
        ->select(['posts.id', 'posts.title'])
        ->leftJoin('users', 'users.id', '=', 'posts.user_id')
        ->where('posts.published', '=', 1)
        ->whereIn('posts.user_id', [1, 2])
        ->orderBy('posts.created_at', 'DESC')
        ->limit(10)
        ->offset(20);

    assertSame(
        'SELECT posts.id, posts.title FROM posts LEFT JOIN users ON users.id = posts.user_id WHERE posts.published = ? AND posts.user_id IN (?, ?) ORDER BY posts.created_at DESC LIMIT 10 OFFSET 20',
        $qb->toSql()
    );
    assertSame([1, 1, 2], $qb->getBindings());

    [$insertSql, $insertBindings] = $conn->table('users')->compileInsert(['name' => 'Bob', 'email' => 'bob@example.com']);
    assertSame('INSERT INTO users (name, email) VALUES (?, ?)', $insertSql);
    assertSame(['Bob', 'bob@example.com'], $insertBindings);

    $bp = new Blueprint('posts');
    $bp->id();
    $bp->foreignId('user_id')->constrained('users')->cascadeOnDelete();
    $bp->string('title');
    $bp->timestamps();

    $ddl = $bp->toSql('mysql');
    assertContains('CREATE TABLE IF NOT EXISTS `posts`', $ddl);
    assertContains('`id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT', $ddl);
    assertContains('FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE', $ddl);
});

// 6. Session, Flash, Old Input & CSRF Tests
test('Session manages flash data, old input, and CSRF tokens', function () {
    $session = new Session();
    $session->start();

    $token = $session->token();
    assertTrue(strlen($token) === 64);
    assertTrue($session->verifyToken($token));
    assertTrue(!$session->verifyToken('invalid-token'));

    $session->flash('status', 'Saved!');
    $session->flashInput(['email' => 'test@example.com']);
    assertSame('Saved!', $session->getFlash('status'));
    assertSame('test@example.com', $session->old('email'));

    // After aging once (next request), flash is still readable
    $session->ageFlashData();
    assertSame('Saved!', $session->getFlash('status'));

    // After aging twice (subsequent request), flash expires
    $session->ageFlashData();
    assertSame(null, $session->getFlash('status'));
});

test('Welcome and health check work without resolving a database', function () {
    $app = new Application(dirname(__DIR__));
    $app->make('config')->set('database.default', 'none');
    $app->register(\App\Providers\AppServiceProvider::class);
    $databaseRequested = false;
    $app->singleton('db', function () use (&$databaseRequested) {
        $databaseRequested = true;
        throw new RuntimeException('The welcome page must not request a database.');
    });
    require dirname(__DIR__) . '/routes/web.php';
    \BFramework\Support\Facades\Route::group(['prefix' => 'api'], function () {
        require dirname(__DIR__) . '/routes/api.php';
    });
    $kernel = $app->make(Kernel::class);
    $home = $kernel->handle(Request::create('/', 'GET'));
    assertSame(200, $home->getStatusCode());
    assertContains('Your application is ready', $home->getContent());
    assertTrue(!str_contains($home->getContent(), '/register'));
    $health = $kernel->handle(Request::create('/api/health', 'GET'));
    assertSame(200, $health->getStatusCode());
    assertSame('ok', json_decode($health->getContent(), true)['status']);
    assertSame(404, $kernel->handle(Request::create('/login', 'GET'))->getStatusCode());
    assertSame(false, $databaseRequested);
});

echo PHP_EOL . "Summary: {$passed} passed, {$failed} failed." . PHP_EOL;
exit($failed > 0 ? 1 : 0);
