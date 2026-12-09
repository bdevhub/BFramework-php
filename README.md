# BFramework-PHP

**BFramework-PHP** คือ PHP 8.1+ Full-Stack Web Framework สไตล์ Laravel ที่เขียนด้วย Pure PHP + Composer PSR-4 Autoloading (ไม่พึ่งพา external dependencies) ออกแบบให้โค้ดอ่านง่าย น้ำหนักเบา และมีเครื่องมือครบสำหรับการพัฒนาเว็บแอปพลิเคชันและ REST API

---

## สารบัญ (Table of Contents)

1. [ความต้องการระบบ (Requirements)](#1-ความต้องการระบบ-requirements)
2. [การติดตั้งและเริ่มต้นใช้งาน (Installation & Setup)](#2-การติดตั้งและเริ่มต้นใช้งาน-installation--setup)
3. [การสร้างโปรเจกต์ใหม่ในโฟลเดอร์อื่น (Creating New Projects)](#3-การสร้างโปรเจกต์ใหม่ในโฟลเดอร์อื่น-creating-new-projects)
4. [โครงสร้างโฟลเดอร์ (Directory Structure)](#4-โครงสร้างโฟลเดอร์-directory-structure)
5. [คำสั่ง CLI (`php bframe`)](#5-คำสั่ง-cli-php-bframe)
6. [Routing & Controllers](#6-routing--controllers)
7. [Request & Response](#7-request--response)
8. [Middleware](#8-middleware)
9. [Blade-like Views & Template Engine](#9-blade-like-views--template-engine)
10. [Database, Query Builder & Eloquent-like ORM](#10-database-query-builder--eloquent-like-orm)
11. [Migrations & Schema Builder](#11-migrations--schema-builder)
12. [Validation](#12-validation)
13. [Session, Flash Data & CSRF Protection](#13-session-flash-data--csrf-protection)
14. [Authentication](#14-authentication)
15. [IoC / DI Container & Service Providers](#15-ioc--di-container--service-providers)
16. [Facades & Global Helper Functions](#16-facades--global-helper-functions)
17. [Error Handling & Debugging](#17-error-handling--debugging)
18. [การรันทดสอบ (Automated Tests)](#18-การรันทดสอบ-automated-tests)

---

## 1. ความต้องการระบบ (Requirements)

- **PHP** `^8.1`
- **PHP Extensions**: `pdo`, `pdo_mysql` (หรือ `pdo_sqlite`), `mbstring`, `openssl`, `json`, `session`
- **Composer** `2.x`

---

## 2. การติดตั้งและเริ่มต้นใช้งาน (Installation & Setup)

1. สร้างไฟล์ autoload ของ Composer:
   ```powershell
   composer dump-autoload
   ```
2. ตรวจสอบและตั้งค่าไฟล์ `.env` (ค่าเริ่มต้นตั้งไว้สำหรับ MySQL บน Laragon):
   ```env
   APP_NAME=BFramework
   APP_ENV=local
   APP_DEBUG=true
   APP_URL=http://127.0.0.1:8000
   APP_TIMEZONE=Asia/Bangkok

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=bframework
   DB_USERNAME=root
   DB_PASSWORD=
   DB_CHARSET=utf8mb4
   ```
3. (ถ้าใช้ฐานข้อมูล) สร้าง database ชื่อ `bframework` ใน MySQL แล้วรัน Migration:
   ```powershell
   php bframe migrate
   ```
4. สตาร์ท Development Server:
   ```powershell
   php bframe serve
   ```
   เปิดเบราว์เซอร์ไปที่ `http://127.0.0.1:8000` (หรือลอง API ที่ `http://127.0.0.1:8000/api/health`)

---

## 3. การสร้างโปรเจกต์ใหม่ในโฟลเดอร์อื่น (Creating New Projects)

BFramework มีคำสั่ง `php bframe create` สำหรับสร้างโครงสร้างแอปใหม่ในโฟลเดอร์อื่น โดยแชร์แกน `core/` จากโฟลเดอร์นี้ผ่าน Composer Path Repository (symlink):

### กรณีรันจากโฟลเดอร์ `BFramework-PHP`
```powershell
php bframe create C:\laragon\www\my-app
```

### กรณีเปิดเทอร์มินัลอยู่ในโฟลเดอร์ปลายทางอยู่แล้ว (เช่น `my-app>`)
ให้ชี้ path มาที่ไฟล์ `bframe` ของ `BFramework-PHP`:
```powershell
php "C:\Users\overh\OneDrive\Bank\Projecj_web\Ai - Affiliate\__EX\Framework\BFramework-PHP\bframe" create
```

### Options ของคำสั่ง `create`
- `--no-install` : สร้างไฟล์โครงสร้างทั้งหมด แต่ยังไม่รัน `composer install`
- `--force` : เขียนทับไฟล์ starter เดิมแม้ในโฟลเดอร์นั้นจะมี `composer.json` อยู่แล้ว

หลังสร้างเสร็จให้เข้าไปในโฟลเดอร์ใหม่แล้วรัน:
```powershell
cd C:\laragon\www\my-app
php bframe serve
```

> **หมายเหตุ (Laragon):** เมื่อสร้างโปรเจกต์ไว้ใน `C:\laragon\www\my-app` ตัว `public/.htaccess` พร้อมรองรับ Pretty URLs ผ่าน Apache Virtual Host ของ Laragon ทันที

---

## 4. โครงสร้างโฟลเดอร์ (Directory Structure)

```text
BFramework-PHP/
├── app/
│   ├── Http/
│   │   ├── Controllers/          # Controllers ของแอป (สืบทอดจาก Controller)
│   │   └── Middleware/           # Middleware (VerifyCsrfToken, Authenticate, GuestMiddleware)
│   ├── Models/                   # ORM Models (สืบทอดจาก BFramework\Database\Model)
│   └── Providers/                # Service Providers (AppServiceProvider)
├── bootstrap/
│   └── app.php                   # Boot Application, Middleware Groups, และ Routes
├── config/
│   ├── app.php                   # ตั้งค่าชื่อแอป, env, debug, url, timezone
│   ├── database.php              # ตั้งค่าการเชื่อมต่อ MySQL / SQLite
│   └── view.php                  # ตั้งค่า path ของ views และ compiled cache
├── core/                         # แกนหลักของ BFramework (Namespace: BFramework\)
│   ├── Auth/                     # ระบบ Authentication
│   ├── Console/                  # CLI Runner และคำสั่ง php bframe
│   ├── Container/                # IoC / DI Container
│   ├── Database/                 # Connection, QueryBuilder, Model, Schema, Migrator
│   ├── Exceptions/               # Handler, HttpException, ValidationException
│   ├── Foundation/               # Application, Config, Env, ServiceProvider
│   ├── Http/                     # Kernel, Request, Response, RedirectResponse, MiddlewareInterface
│   ├── Routing/                  # Router, Route
│   ├── Session/                  # Session, Flash Data, CSRF Token
│   ├── Support/                  # Facades และ helpers.php
│   ├── Validation/               # Validator
│   └── View/                     # BladeCompiler, ViewFactory
├── database/
│   └── migrations/               # ไฟล์ Migration ของฐานข้อมูล
├── public/
│   ├── .htaccess                 # Apache URL Rewrite
│   └── index.php                 # Front Controller (Entry Point ของเว็บ)
├── resources/
│   └── views/                    # ไฟล์ Template (.blade.php)
├── routes/
│   ├── web.php                   # Web Routes (ถูกครอบด้วย middleware 'web')
│   └── api.php                   # API Routes (มี prefix '/api' และ middleware 'api')
├── storage/
│   ├── cache/views/              # Cache ของ Blade template ที่ compile แล้ว
│   └── logs/                     # โฟลเดอร์เก็บ Log
├── tests/
│   └── run.php                   # Automated Test Suite
├── .env                          # Environment Variables ของเครื่องปัจจุบัน
├── .env.example                  # ต้นแบบ .env
├── bframe                        # CLI Entry Point
└── composer.json                 # PSR-4 Autoload & Package Config
```

---

## 5. คำสั่ง CLI (`php bframe`)

| คำสั่ง | คำอธิบาย |
| :--- | :--- |
| `php bframe list` | แสดงรายการคำสั่ง CLI ทั้งหมด |
| `php bframe create [path] [--force] [--no-install]` | สร้างโปรเจกต์ใหม่ในโฟลเดอร์ที่ระบุ (ค่าเริ่มต้น `.`) |
| `php bframe serve [--host=127.0.0.1] [--port=8000]` | เปิด PHP Development Server ชี้ไปที่ `public/` |
| `php bframe route:list` | แสดงตาราง Routes ทั้งหมด (Method, URI, Name, Action, Middleware) |
| `php bframe make:controller <Name> [--resource\|-r]` | สร้าง Controller ใหม่ (รองรับโฟลเดอร์ย่อย เช่น `Api/ProductController`) |
| `php bframe make:model <Name> [-m\|--migration]` | สร้าง ORM Model (ใส่ `-m` เพื่อสร้างไฟล์ Migration คู่กัน) |
| `php bframe make:migration <name>` | สร้างไฟล์ Migration พร้อม timestamp (เช่น `create_orders_table`) |
| `php bframe make:middleware <Name>` | สร้าง Middleware ใหม่ใน `app/Http/Middleware/` |
| `php bframe migrate` | รัน Migration ที่ยังไม่เคยรันทั้งหมด |
| `php bframe migrate:rollback` | ย้อนกลับ Migration batch ล่าสุด |
| `php bframe view:clear` | ล้างไฟล์ Blade cache ทั้งหมดใน `storage/cache/views/` |

---

## 6. Routing & Controllers

กำหนด Web Routes ใน `routes/web.php` และ API Routes ใน `routes/api.php` (ระบบใน `bootstrap/app.php` จะใส่ prefix `/api` ให้ `routes/api.php` อัตโนมัติ)

### การประกาศ Route พื้นฐาน
```php
use App\Http\Controllers\HomeController;
use BFramework\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::post('/contact', [HomeController::class, 'send']);
Route::put('/posts/{id}', [PostController::class, 'update']);
Route::patch('/posts/{id}', [PostController::class, 'update']);
Route::delete('/posts/{id}', [PostController::class, 'destroy']);
Route::match(['GET', 'POST'], '/webhook', fn () => ['ok' => true]);
Route::any('/fallback', fn () => 'Matched any method');
```

### Route Parameters & Optional Parameters
```php
// Parameter บังคับ
Route::get('/posts/{id}', function (string $id) {
    return ['post_id' => $id];
})->name('posts.show');

// Parameter แบบไม่บังคับ (Optional)
Route::get('/blog/{slug?}', function (?string $slug = 'latest') {
    return "Showing: {$slug}";
});
```

### Route Groups & Named Routes
```php
Route::group(['prefix' => 'admin', 'middleware' => ['auth'], 'name' => 'admin.'], function () {
    Route::get('/dashboard', [AdminController::class, 'index'])->name('dashboard');
    // URI: /admin/dashboard | Name: admin.dashboard
});

// สร้าง URL จากชื่อ Route
$url = route('posts.show', ['id' => 10]); // "/posts/10"
```

### Resource Routes
```php
Route::resource('posts', PostController::class);
```
สร้าง 7 RESTful actions ให้อัตโนมัติ (`index`, `create`, `store`, `show`, `edit`, `update`, `destroy`) พร้อมชื่อ `posts.index`, `posts.create`, `posts.store`, `posts.show`, `posts.edit`, `posts.update`, `posts.destroy`

### Controller & Dependency Injection
เมธอดใน Controller สามารถ Type-hint คลาสใด ๆ (เช่น `Request`, `Auth`, `Application`, Service) และ Route parameters เพื่อรับค่าอัตโนมัติ:
```php
namespace App\Http\Controllers;

use BFramework\Http\Request;
use BFramework\Http\Response;

class PostController extends Controller
{
    public function show(Request $request, int $id): Response
    {
        return $this->json([
            'id' => $id,
            'tab' => $request->query('tab', 'overview'),
        ]);
    }
}
```
> หมายเหตุ: ถ้า Controller หรือ Closure คืนค่าเป็น `array` หรือ `JsonSerializable` (เช่น Model) ตัว Router จะแปลงเป็น JSON Response ให้อัตโนมัติ หรือถ้าคืน `string` จะแปลงเป็น HTML Response

---

## 7. Request & Response

### การอ่านค่าจาก `Request`
```php
$request->method();              // GET, POST, PUT, PATCH, DELETE (รองรับ _method spoofing)
$request->isMethod('POST');
$request->path();                // เช่น "/api/posts"
$request->input('name', 'Guest');// อ่านจาก body หรือ query
$request->query('page', 1);      // อ่านเฉพาะ query string
$request->post('title');         // อ่านเฉพาะ POST/JSON body
$request->all();                 // ข้อมูลทั้งหมด (query + body)
$request->only(['name', 'email']);
$request->except(['_token']);
$request->has('email');
$request->header('Authorization');
$request->isJson();
$request->expectsJson();
$request->file('avatar');
$request->ip();
```

### การสร้าง `Response` และ `RedirectResponse`
```php
use BFramework\Http\Response;
use BFramework\Http\RedirectResponse;

// HTML / Text / JSON
return Response::html('<h1>Hello</h1>', 200);
return Response::json(['data' => $items], 201);
return response('Plain text', 200)->header('X-Custom', '1');

// Redirect
return redirect('/dashboard');
return back();
return RedirectResponse::toRoute('home')
    ->with('status', 'บันทึกข้อมูลสำเร็จ');

// Redirect พร้อม Errors และ Old Input
return back()
    ->withErrors(['email' => ['อีเมลนี้ไม่ถูกต้อง']])
    ->withInput($request->except(['password']));
```

---

## 8. Middleware

สร้าง Middleware ด้วย `php bframe make:middleware EnsureAdmin`:
```php
namespace App\Http\Middleware;

use BFramework\Http\MiddlewareInterface;
use BFramework\Http\Request;
use BFramework\Http\Response;
use Closure;

class EnsureAdmin implements MiddlewareInterface
{
    public function handle(Request $request, Closure $next): Response
    {
        if (auth()->guest()) {
            return redirect('/login');
        }

        return $next($request);
    }
}
```

ลงทะเบียน alias ใน `bootstrap/app.php`:
```php
$kernel->setRouteMiddleware([
    'auth' => Authenticate::class,
    'guest' => GuestMiddleware::class,
    'csrf' => VerifyCsrfToken::class,
    'admin' => EnsureAdmin::class,
]);
```

ใช้งานบน Route:
```php
Route::get('/admin', [AdminController::class, 'index'])->middleware('admin');
```

---

## 9. Blade-like Views & Template Engine

ไฟล์ View เก็บใน `resources/views/` นามสกุล `.blade.php` (ระบบจะ compile เป็น PHP cache ไว้ที่ `storage/cache/views/` และ recompile อัตโนมัติเมื่อไฟล์ต้นฉบับถูกแก้ไข)

### การแสดงผลจาก Controller
```php
return view('welcome', ['version' => '1.0.0']);
// หรือใน Controller:
return $this->view('posts.index', compact('posts'));
```

### Syntax ที่รองรับ
```blade
{{-- Comment (ไม่แสดงใน HTML) --}}

{{-- แสดงผลแบบ Escape XSS อัตโนมัติ --}}
<h1>{{ $title }}</h1>

{{-- แสดงผลแบบ Raw HTML --}}
<div>{!! $htmlContent !!}</div>

{{-- Layout Inheritance --}}
@extends('layouts.app')

@section('title', 'Home Page')

@section('content')
    @include('partials.alert', ['type' => 'info'])

    <form method="POST" action="{{ route('posts.update', ['id' => 1]) }}">
        @csrf
        @method('PUT')

        <input type="text" name="title" value="{{ old('title') }}">
        @error('title')
            <p class="error">{{ $message }}</p>
        @enderror
    </form>

    @auth
        <p>Welcome back!</p>
    @endauth

    @guest
        <a href="{{ route('login') }}">Please login</a>
    @endguest

    @if(count($posts) > 0)
        @foreach($posts as $post)
            <article>{{ $post->title }}</article>
        @endforeach
    @else
        <p>No posts found.</p>
    @endif
@endsection
```
Directives ทั้งหมดที่รองรับ: `{{ }}`, `{!! !!}`, `{{-- --}}`, `@php ... @endphp`, `@extends`, `@section`, `@endsection`, `@yield`, `@include`, `@csrf`, `@method`, `@auth/@endauth`, `@guest/@endguest`, `@error/@enderror`, `@if/@elseif/@else/@endif`, `@unless/@endunless`, `@isset/@endisset`, `@empty/@endempty`, `@foreach/@endforeach`, `@for/@endfor`, `@while/@endwhile`.

---

## 10. Database, Query Builder & Eloquent-like ORM

การเชื่อมต่อฐานข้อมูลเป็นแบบ **Lazy Connection** (จะเปิด PDO เมื่อมีการ Query จริงเท่านั้น)

### Query Builder (`DB` Facade)
```php
use BFramework\Support\Facades\DB;

// SELECT
$posts = DB::table('posts')
    ->select(['posts.id', 'posts.title', 'users.name as author'])
    ->leftJoin('users', 'users.id', '=', 'posts.user_id')
    ->where('posts.published', 1)
    ->whereIn('posts.user_id', [1, 2, 3])
    ->whereNotNull('posts.title')
    ->orderBy('posts.created_at', 'DESC')
    ->limit(10)
    ->offset(0)
    ->get();

$first = DB::table('users')->where('email', 'a@b.com')->first();
$user  = DB::table('users')->find(1);
$total = DB::table('posts')->where('published', 1)->count();
$page  = DB::table('posts')->latest()->paginate(perPage: 15, page: 1);

// INSERT / UPDATE / DELETE
$id = DB::table('posts')->insertGetId([
    'user_id' => 1,
    'title' => 'Hello BFramework',
    'slug' => 'hello-bframework',
    'body' => 'Content...',
]);

DB::table('posts')->where('id', $id)->update(['published' => 1]);
DB::table('posts')->where('id', $id)->delete();

// Transaction
DB::transaction(function ($db) {
    $db->table('accounts')->where('id', 1)->update(['balance' => 900]);
    $db->table('accounts')->where('id', 2)->update(['balance' => 1100]);
});
```

### Eloquent-like ORM (`Model`)
สร้าง Model ด้วย `php bframe make:model Post -m`:
```php
namespace App\Models;

use BFramework\Database\Model;

class Post extends Model
{
    protected string $table = 'posts';
    protected array $fillable = ['user_id', 'title', 'slug', 'body', 'published'];
    protected array $hidden = [];

    public function author(): ?User
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
```

การใช้งาน Model:
```php
// ดึงข้อมูล
$all   = Post::all();
$post  = Post::find(1);
$post  = Post::findOrFail(1); // คืน 404 HttpException อัตโนมัติถ้าไม่พบ
$post  = Post::firstWhere('slug', 'hello-bframework');
$rows  = Post::where('published', 1)->orderBy('id', 'DESC')->get();
$count = Post::count();

// สร้างและแก้ไข
$post = Post::create([
    'user_id' => 1,
    'title' => 'My First Post',
    'slug' => 'my-first-post',
    'body' => 'Hello!',
]);

$post->update(['title' => 'Updated Title']);

$post->published = 1;
$post->save();

// ลบ
$post->delete();

// Relationships
$posts = $user->posts();   // hasMany
$author = $post->author(); // belongsTo
```

---

## 11. Migrations & Schema Builder

สร้าง Migration ด้วย `php bframe make:migration create_products_table`:
```php
use BFramework\Database\Schema\Blueprint;
use BFramework\Database\Schema\Migration;
use BFramework\Database\Schema\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('sku')->unique();
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2)->default(0);
            $table->integer('stock')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
```
รันและย้อนกลับ:
```powershell
php bframe migrate
php bframe migrate:rollback
```

---

## 12. Validation

สามารถใช้ผ่าน `$request->validate(...)` หรือ `Validator::make(...)` โดยตรง:
```php
// แบบใช้กับ Request (ถ้าไม่ผ่าน: API คืน 422 JSON, Web จะ Redirect กลับพร้อม errors + old input)
$validated = $request->validate([
    'name' => 'required|string|min:2|max:100',
    'email' => 'required|email|unique:users,email',
    'password' => 'required|min:6|confirmed',
    'role' => 'in:user,admin',
]);

// แบบใช้ Validator โดยตรง
use BFramework\Validation\Validator;

$validator = Validator::make($data, [
    'age' => 'nullable|integer|min:18',
], [
    'age.min' => 'อายุต้องไม่ต่ำกว่า 18 ปี',
]);

if ($validator->fails()) {
    $errors = $validator->errors();
}
```
กฎที่รองรับ: `required`, `nullable`, `string`, `numeric`, `integer`, `boolean`, `email`, `min:n`, `max:n`, `confirmed`, `in:a,b,c`, `unique:table,column`.

---

## 13. Session, Flash Data & CSRF Protection

```php
// เก็บ/อ่านค่า Session
session()->put('cart_count', 3);
$count = session('cart_count', 0);
session()->forget('cart_count');

// Flash Data (อยู่ได้ 1 request ถัดไป)
session()->flash('status', 'ดำเนินการเรียบร้อย');
$status = session()->getFlash('status');

// CSRF Token (Middleware VerifyCsrfToken ทำงานอัตโนมัติในกลุ่ม web)
$token = csrf_token();
```
ในฟอร์ม HTML ให้ใส่ `@csrf` (หรือ `{!! csrf_field() !!}`) และสำหรับ AJAX ให้ส่ง header `X-CSRF-TOKEN: {{ csrf_token() }}`.

---

## 14. Authentication

```php
use BFramework\Support\Facades\Auth;

// ตรวจสอบล็อกอิน (เช็ก password_verify กับตาราง users อัตโนมัติ)
if (Auth::attempt(['email' => $email, 'password' => $password])) {
    return redirect('/');
}

Auth::login($user); // ล็อกอินด้วย Model
Auth::logout();     // ออกจากระบบ
Auth::check();      // true ถ้าล็อกอินอยู่
Auth::guest();      // true ถ้ายังไม่ล็อกอิน
Auth::id();         // คืน id ของผู้ใช้ปัจจุบัน
Auth::user();       // คืน User Model ปัจจุบัน
```
และใช้งานผ่าน Route Middleware `'auth'` หรือ `'guest'` รวมถึง Blade `@auth` / `@guest` ได้ทันที

---

## 15. IoC / DI Container & Service Providers

ลงทะเบียน Binding หรือ Singleton ใน `app/Providers/AppServiceProvider.php`:
```php
namespace App\Providers;

use App\Services\PaymentGateway;
use BFramework\Foundation\ServiceProvider;
use BFramework\Support\Facades\View;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PaymentGateway::class, fn () => new PaymentGateway(config('app.env')));
    }

    public function boot(): void
    {
        View::share('appName', config('app.name', 'BFramework'));
    }
}
```
เมื่อ Controller หรือ Middleware มีการ type-hint `PaymentGateway` ใน constructor หรือเมธอด ตัว `Container` จะ inject instance ให้อัตโนมัติ

---

## 16. Facades & Global Helper Functions

### Facades (`BFramework\Support\Facades\*`)
- `Route` (`router`)
- `DB` (`db`)
- `View` (`view`)
- `Auth` (`auth`)
- `Session` (`session`)
- `Config` (`config`)

### Global Helpers (`core/Support/helpers.php`)
- `app($abstract = null, $parameters = [])` — ดึง Application หรือ resolve class จาก Container
- `env($key, $default = null)` — อ่านค่าจาก `.env`
- `config($key, $default = null)` — อ่านค่าจาก `config/*.php` ด้วย dot notation (เช่น `config('database.default')`)
- `view($name, $data = [])` — คืน `Response` จาก Blade view
- `response($content, $status, $headers)` — สร้าง `Response`
- `redirect($to, $status)` / `back($status)` — สร้าง `RedirectResponse`
- `route($name, $params = [])` — สร้าง URL จาก Named Route
- `url($path = '')` / `asset($path)` — สร้าง URL เต็ม / path จาก root
- `session($key = null, $default = null)` / `old($key, $default = '')`
- `csrf_token()` / `csrf_field()` / `method_field($method)`
- `auth()` — ดึง `Auth` instance
- `abort($code, $message = '')` — โยน `HttpException` (เช่น `abort(403)`)
- `e($value)` — Escape HTML
- `dd(...$vars)` — Dump and Die สำหรับ debug

---

## 17. Error Handling & Debugging

- เมื่อ `APP_DEBUG=true` ใน `.env`:
  - Web Request จะแสดงหน้า Error Debug พร้อม Exception Class, Message, File/Line และ Stack Trace
  - API Request (`/api/*` หรือ `Accept: application/json`) จะคืน JSON พร้อม `exception`, `file`, `line`, `trace`
- เมื่อ `APP_DEBUG=false`:
  - จะซ่อนรายละเอียด Stack Trace และแสดงหน้า View `resources/views/errors/{status}.blade.php` (เช่น `errors/404.blade.php`) ถ้ามีอยู่

---

## 18. การรันทดสอบ (Automated Tests)

รันชุดทดสอบ Core Framework ทั้งหมดด้วย:
```powershell
php tests/run.php
```
หรือผ่าน Composer script:
```powershell
composer test
```
ครอบคลุมการทดสอบ DI Container, Router & Middleware, BladeCompiler & ViewFactory (รวมถึง XSS escaping), Validator, QueryBuilder & Schema Blueprint และ Session/Flash/CSRF
