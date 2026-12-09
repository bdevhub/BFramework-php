# BFramework-PHP

A clean, full-stack **Laravel-inspired PHP 8.1+ MVC Framework** built with Pure PHP and Composer PSR-4 autoloading.

## Features
- **IoC / DI Container** with Reflection Auto-Wiring & **Facades** (`Route`, `DB`, `View`, `Auth`, `Session`, `Config`)
- **HTTP Kernel & Middleware Pipeline** (`web`, `api`, `auth`, `guest`, `csrf`)
- **Expressive Router** supporting REST verbs, `{param}` & `{param?}`, Route Groups, Named Routes, and `Route::resource()`
- **Blade-like Template Engine** (`.blade.php`) supporting `{{ }}`, `{!! !!}`, `@extends`, `@section`, `@yield`, `@include`, `@if/@foreach/@for`, `@csrf`, `@method`, `@auth/@guest`, `@error` with automatic compile cache
- **Database Layer**: Lazy PDO Connection, Fluent **Query Builder**, **Eloquent-like ORM Model** (`all`, `find`, `findOrFail`, `where`, `create`, `save`, `update`, `delete`, `hasMany`, `belongsTo`), and **Schema Migrations**
- **Validation, Session, Flash Data, CSRF Protection & Auth**
- **Artisan-like CLI (`php bframe`)**

## Quick Start

1. Generate Composer autoloader:
   ```bash
   composer dump-autoload
   ```
2. Configure `.env` with your MySQL credentials (default is Laragon `127.0.0.1:3306`, user `root`, empty password, database `bframework`).
3. Run database migrations (once your database exists):
   ```bash
   php bframe migrate
   ```
4. Start the development server:
   ```bash
   php bframe serve
   ```
   Open `http://127.0.0.1:8000` in your browser.

## CLI Commands

```bash
php bframe list                                    # List all commands
php bframe serve [--host=127.0.0.1] [--port=8000]  # Start dev server
php bframe route:list                              # Display all routes
php bframe make:controller PostController --resource
php bframe make:model Post -m                      # Create Model + Migration
php bframe make:migration create_tags_table
php bframe make:middleware EnsureAdmin
php bframe migrate                                 # Run pending migrations
php bframe migrate:rollback                        # Rollback last batch
php bframe view:clear                              # Clear compiled Blade views
```

## Running Tests

```bash
php tests/run.php
```
