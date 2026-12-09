@extends('layouts.app')

@section('title', 'Welcome to BFramework')

@section('content')
    <div style="text-align:center; padding: 2.5rem 0 2rem;">
        <span style="display:inline-block; padding: 0.3rem 0.85rem; border-radius:999px; background: rgba(244,63,94,0.16); color:#fda4af; font-size:0.82rem; font-weight:600; margin-bottom:1rem;">
            BFramework v{{ $version }} &middot; {{ strtoupper($env) }}
        </span>
        <h1 style="font-size: clamp(2rem, 4vw, 3.2rem); margin: 0 0 1rem; letter-spacing: -0.03em;">
            Build PHP Apps Like <span style="color:#f43f5e;">Laravel</span>
        </h1>
        <p style="color:#94a3b8; max-width: 640px; margin: 0 auto 1.75rem; line-height:1.65; font-size:1.05rem;">
            A lightweight, full-stack PHP 8.1+ MVC framework with DI Container, Facades, Middleware,
            Blade-like Views, Query Builder &amp; ORM, Migrations, and an Artisan-style CLI.
        </p>
        <div style="display:flex; gap:0.85rem; justify-content:center; flex-wrap:wrap;">
            <a href="{{ route('api.health') }}" class="btn">Test JSON API</a>
            <a href="{{ route('register') }}" class="btn btn-outline">Try Auth &amp; CSRF</a>
        </div>
    </div>

    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem; margin-top: 1.5rem;">
        @foreach($features as $feature)
            <div class="card">
                <h3 style="margin: 0 0 0.5rem; font-size: 1.05rem; color: #f8fafc;">{{ $feature['title'] }}</h3>
                <p style="margin: 0; color: #94a3b8; font-size: 0.92rem; line-height: 1.55;">{{ $feature['desc'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="card" style="margin-top: 1.75rem;">
        <h3 style="margin: 0 0 0.75rem;">Quick CLI Commands</h3>
        <pre style="margin:0; background:#0f172a; padding:1rem; border-radius:10px; overflow-x:auto; color:#38bdf8; font-size:0.88rem; line-height:1.7;">php bframe serve
php bframe route:list
php bframe make:controller ProductController --resource
php bframe make:model Product -m
php bframe migrate</pre>
    </div>
@endsection
