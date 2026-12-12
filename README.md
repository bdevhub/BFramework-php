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
- **PHP Extensions**: `mbstring`, `openssl`, `json`, `session` ส่วน `pdo` และ `pdo_mysql` (หรือ `pdo_sqlite`) ใช้เฉพาะเมื่อต้องการเชื่อมต่อฐานข้อมูล
- **Composer** `2.x`

---

## 2. การติดตั้งและเริ่มต้นใช้งาน (Installation & Setup)

### 2.1 ติดตั้งและเปิดแอป

ใช้ Composer สร้างโปรเจกต์ได้เลย โดยไม่ต้องติดตั้ง CLI แบบ global:

```powershell
composer create-project bdevhub/bframework-php example-app
cd example-app
php bframe serve
```

หากอยู่ในโฟลเดอร์ว่างที่จะใช้เป็นแอปแล้ว:

```powershell
composer create-project bdevhub/bframework-php .
php bframe serve
```

เปิด `http://127.0.0.1:8000` จะพบหน้า Welcome ของ BFramework พร้อมเริ่มเขียนเว็บได้ทันที ตัวติดตั้งสร้าง `.env`, โฟลเดอร์ storage และ autoload ให้เอง ไม่มีการสร้างฐานข้อมูลหรือรัน migration อัตโนมัติ ค่าเริ่มต้นคือ `DB_CONNECTION=none` และเปิดเฉพาะหน้า Welcome กับ API health check

หลังติดตั้ง เรียกคำสั่งจากโฟลเดอร์แอปด้วย `php bframe` เช่น `php bframe route:list` หรือ `php bframe make:controller ProductController` ไม่ต้องรันคำสั่งสร้างแอปซ้ำ

> ขั้นตอนติดตั้งอัตโนมัติ ค่าเริ่มต้นที่ไม่ใช้ฐานข้อมูล และคำสั่ง `new` รองรับตั้งแต่รุ่น `v1.0.1`

### 2.2 ตั้งค่าแอปและฐานข้อมูล (เฉพาะเมื่อต้องการใช้)

หน้าเริ่มต้นไม่ต้องใช้ฐานข้อมูล ข้ามหัวข้อนี้ได้ หากต้องการใช้ Model, migration หรือตัวอย่างระบบสมาชิก ให้เปลี่ยน `DB_CONNECTION=none` ใน `.env` เป็น `mysql` แล้วตั้งค่าดังนี้:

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

หน้าแรกและ `/api/health` ใช้ตรวจสอบแอปได้โดยไม่ต้องตั้งค่าฐานข้อมูล หากต้องการใช้สมัครสมาชิก ล็อกอิน หรือ API ของ posts ให้เปิด MySQL และสร้างฐานข้อมูลก่อน เช่น รัน SQL นี้ผ่านเครื่องมือจัดการฐานข้อมูล:

```sql
CREATE DATABASE bframework CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

ตั้งค่า `DB_DATABASE`, `DB_USERNAME` และ `DB_PASSWORD` ให้ตรงกับเครื่องของคุณ จากนั้นรันในโฟลเดอร์ `my-app`:

```powershell
php bframe migrate
```

### 2.3 เปิดเว็บและตรวจสอบ

รันจากโฟลเดอร์ `my-app`:

```powershell
php bframe serve
```

เปิดหน้าแรกที่ `http://127.0.0.1:8000` และตรวจสอบ API ที่ `http://127.0.0.1:8000/api/health` ซึ่งควรตอบ JSON ที่มี `"status": "ok"` หลังตั้งค่าฐานข้อมูลและ migrate แล้ว สามารถลองสมัครสมาชิกที่ `/register` และล็อกอินที่ `/login` ได้ กด `Ctrl+C` เพื่อหยุดเซิร์ฟเวอร์

ถ้าพอร์ต 8000 ถูกใช้อยู่ ให้เปลี่ยนพอร์ตและตั้ง `APP_URL` ใน `.env` ให้ตรงกัน:

```powershell
php bframe serve --port=8080
```

### 2.4 เรียกคำสั่งและเริ่มเขียนแอป

หลังสร้างแอปแล้ว ใช้ `php bframe` จากโฟลเดอร์หลักของแอป:

```powershell
php bframe list
php bframe route:list
php bframe make:controller ProductController --resource
php bframe make:model Product -m
```

กำหนด URL ใน `routes/web.php` หรือ `routes/api.php` เขียน Controller ใน `app/Http/Controllers/` และหน้าเว็บใน `resources/views/` หากสร้าง migration ใหม่ ให้แก้ไขไฟล์ใน `database/migrations/` แล้วรัน `php bframe migrate` เพื่อปรับฐานข้อมูล

เมื่อย้ายแอปหรือ clone แอปไปเครื่องใหม่ ให้รัน `composer install` คัดลอก `.env.example` เป็น `.env` แล้วตั้งค่าใหม่ ไม่ต้องสั่ง `create` ซ้ำ เก็บ `composer.json` และ `composer.lock` ไว้ใน Git เพื่อให้ติดตั้ง dependencies ชุดเดียวกันได้

สำหรับแอปที่ใช้ framework เป็น dependency ใน `vendor/` ให้อัปเดตด้วย `composer update bdevhub/bframework-php` ส่วนโปรเจกต์ที่สร้างด้วย `composer create-project` มี framework อยู่ใน `core/` ของตัวเอง ต้องนำการแก้ไข framework รุ่นใหม่มารวมกับซอร์สและทดสอบก่อนใช้งาน

### 2.5 ใช้กับ Apache / Laragon

ตั้ง Document Root ของ Virtual Host ให้ชี้ไปที่โฟลเดอร์ `my-app/public` เปิด `mod_rewrite` และอนุญาต `.htaccess` ด้วย `AllowOverride All` แล้ว reload Apache ตัวอย่างเช่น `C:/laragon/www/my-app/public` ไม่ใช่โฟลเดอร์หลักของแอป จากนั้นตั้ง `APP_URL` ให้ตรงกับโดเมน เช่น `http://my-app.test`

สำหรับเซิร์ฟเวอร์ที่ให้ผู้ใช้งานเข้าถึงจริง ให้ใช้ Apache หรือ Nginx ร่วมกับ PHP แทน `php bframe serve` ตั้ง `APP_ENV=production`, `APP_DEBUG=false` และให้ PHP เขียนไฟล์ใน `storage/` รวมถึงโฟลเดอร์ session ที่กำหนดใน `php.ini` ได้

---

## 3. การสร้างโปรเจกต์ใหม่ในโฟลเดอร์อื่น (Creating New Projects)

จากแอปที่ติดตั้ง framework ผ่าน Composer แล้ว สามารถสร้างแอปอีกโฟลเดอร์ได้:

```powershell
composer create-project bdevhub/bframework-php ../another-app
cd ../another-app
php bframe serve
```

แอปใหม่จะติดตั้ง framework จาก Packagist และมี `.env` ของตัวเอง โดยไม่ผูกกับ path ของแอปต้นทาง

### สร้างแอปด้วย `bframe new` (ติดตั้ง CLI แบบ global)

หากต้องการใช้คำสั่งสั้น ๆ แบบ `laravel new` ให้ติดตั้ง CLI ครั้งเดียวต่อเครื่อง:

```powershell
composer global require bdevhub/bframework-php
```

เพิ่มโฟลเดอร์ Composer global bin ลงใน `PATH` ของระบบ โดยดูตำแหน่งได้ด้วยคำสั่งนี้ แล้วเปิด Terminal ใหม่:

```powershell
composer global config bin-dir --absolute
```

จากนั้นเปิด Terminal ในโฟลเดอร์ที่ต้องการเก็บโปรเจกต์แล้วสร้างแอป:

```powershell
bframe new example-app
cd example-app
php bframe serve
```

หากอยู่ในโฟลเดอร์ว่างที่จะใช้เป็นแอปอยู่แล้ว ให้ใช้ `bframe new` โดยไม่ระบุชื่อโฟลเดอร์ หรือใช้ `bframe new .` ได้เช่นกัน:

```powershell
bframe new
php bframe serve
```

คำสั่งนี้สร้างไฟล์ในโฟลเดอร์ปัจจุบันโดยไม่สร้างโฟลเดอร์ซ้อน ทุกแบบสร้าง `.env` ให้อัตโนมัติ ใช้ `DB_CONNECTION=none` และเปิดหน้า Welcome ได้ทันทีโดยไม่ต้องสร้างฐานข้อมูลหรือรัน migration

CLI แบบ global ต้องใช้แพ็กเกจรุ่นที่มีคำสั่ง `new` แล้ว เมื่อมีรุ่นใหม่เผยแพร่ให้อัปเดตด้วย `composer global update bdevhub/bframework-php`

### ใช้ `php bframe new` จากโปรเจกต์ที่มีอยู่

หากไม่ติดตั้ง global CLI สามารถใช้ไฟล์ `bframe` ของโปรเจกต์ที่ติดตั้งแล้วสร้างแอปอีกโฟลเดอร์ได้:

```powershell
php bframe new ../another-app
cd ../another-app
php bframe serve
```

กรณีเรียกจากโปรเจกต์ที่มี `core/` ของตัวเอง แอปใหม่จะเชื่อม framework ต้นทางด้วย Composer Path Repository ผ่าน symlink/junction จึงต้องเก็บโฟลเดอร์ต้นทางไว้ หากต้องการโปรเจกต์ที่แยกจากต้นทางให้ใช้ `composer create-project` ตามตัวอย่างแรก

### Options ของ `bframe new` และ `php bframe create`

| Option | การใช้งาน |
| :--- | :--- |
| `--no-install` | สร้างไฟล์แอป แล้วให้รัน `composer install` ในโฟลเดอร์ปลายทางเองก่อนใช้งาน |
| `--force` | อนุญาตให้เขียนทับไฟล์ starter ที่มีอยู่ ควรสำรองโค้ดก่อนใช้ |

หากปลายทางมีไฟล์หรือโฟลเดอร์ starter อยู่แล้ว คำสั่งจะหยุดก่อนเขียนทับ ส่วน `.env` ที่มีอยู่แล้วจะถูกเก็บไว้

### สำหรับผู้พัฒนา framework จากซอร์ส

หากดาวน์โหลดหรือ clone repository นี้เพื่อแก้ไข framework โดยตรง ให้รันจากโฟลเดอร์ repository:

```powershell
composer install
```

คัดลอก `.env.example` เป็น `.env` แล้วตั้งค่าตามหัวข้อ 2 จากนั้นใช้ `php bframe serve` หรือสร้างแอปสำหรับพัฒนาควบคู่กัน:

```powershell
php bframe create ../my-dev-app
```

กรณีสร้างจาก repository โดยตรง แอปจะใช้ Composer Path Repository เชื่อมไปยังซอร์ส framework ผ่าน symlink/junction จึงต้องเก็บโฟลเดอร์ซอร์สไว้ตาม path ที่ระบุใน `composer.json`

---

## 4. โครงสร้างโฟลเดอร์ (Directory Structure)

แอปที่ติดตั้งด้วย `composer create-project` มีทั้งโค้ดแอปและ framework อยู่ในโปรเจกต์เดียวกัน:

```text
my-app/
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
├── database/
│   └── migrations/               # ไฟล์ Migration ของฐานข้อมูล
├── core/                         # โค้ด framework (BFramework namespace)
├── tests/
│   └── run.php                   # ชุดทดสอบ framework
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
├── vendor/
│   └── autoload.php              # Composer autoloader และ dependencies
├── .env                          # Environment Variables ของเครื่องปัจจุบัน
├── .env.example                  # ต้นแบบ .env
├── bframe                        # CLI Entry Point
├── composer.json                 # Dependencies และ App autoload
└── composer.lock                 # เวอร์ชัน dependencies ของแอป
```

---

## 5. คำสั่ง CLI (`php bframe`)

รันจากโฟลเดอร์หลักของแอปหลังติดตั้งด้วย `composer create-project` แล้ว:

| คำสั่ง | คำอธิบาย |
| :--- | :--- |
| `php bframe list` | แสดงรายการคำสั่ง CLI ทั้งหมด |
| `bframe new [directory] [--no-install] [--force]` | สร้างแอปผ่าน global CLI ค่าเริ่มต้นคือโฟลเดอร์ปัจจุบัน |
| `php bframe new [directory] [--no-install] [--force]` | สร้างแอปใหม่ ค่าเริ่มต้นคือโฟลเดอร์ปัจจุบัน |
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

### แก้ปัญหาการติดตั้งและเรียก CLI

| อาการ | วิธีตรวจสอบและแก้ไข |
| :--- | :--- |
| `Could not open input file: bframe` | ตรวจว่าอยู่ในโฟลเดอร์แอป การเริ่มแอปใหม่ให้ใช้ `composer create-project bdevhub/bframework-php example-app` |
| ไม่พบ `vendor/autoload.php` | รัน `composer install` จากโฟลเดอร์แอป |
| `Target already contains ...` | ปลายทางมีไฟล์แอปอยู่แล้ว หากต้องการเปิดแอปเดิมให้ใช้ `php bframe serve` หากต้องการแอปใหม่ให้เลือกโฟลเดอร์ใหม่ |
| `Class App\... not found` | ตรวจว่า `composer.json` มี `autoload.psr-4` กำหนด `"App\\": "app/"` และรัน `composer dump-autoload` |
| เชื่อมต่อฐานข้อมูลไม่ได้หรือไม่พบตาราง | เปิด MySQL ตรวจ `.env` สร้างฐานข้อมูล และรัน `php bframe migrate` |
| `session_start(): ... Permission denied` | ตรวจ `session.save_path` ใน `php.ini` ของ PHP ที่ใช้ และให้ผู้ใช้ที่รัน PHP เขียนโฟลเดอร์นั้นได้ |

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

ชุดทดสอบนี้อยู่ใน repository ของ framework และโปรเจกต์ที่ติดตั้งด้วย `composer create-project` ให้รันจากโฟลเดอร์หลักของโปรเจกต์:
```powershell
php tests/run.php
```
หรือผ่าน Composer script:
```powershell
composer test
```
ครอบคลุมการทดสอบ DI Container, Router & Middleware, BladeCompiler & ViewFactory (รวมถึง XSS escaping), Validator, QueryBuilder & Schema Blueprint และ Session/Flash/CSRF

แอปที่สร้างด้วย `create` จะไม่มี `tests/run.php` หรือ Composer script `test` ติดมาด้วย ให้เพิ่มชุดทดสอบสำหรับแอปของคุณเองตามต้องการ
