<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', $appName ?? 'BFramework')</title>
    <style>
        :root {
            --bg: #0b1120;
            --surface: #111827;
            --card: #1e293b;
            --border: #334155;
            --text: #f8fafc;
            --muted: #94a3b8;
            --accent: #f43f5e;
            --accent-hover: #e11d48;
            --success: #10b981;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: radial-gradient(circle at top right, #1e1b4b, var(--bg) 55%);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        a { color: inherit; text-decoration: none; }
        .nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1100px;
            width: 100%;
            margin: 0 auto;
            padding: 1.25rem 1.5rem;
        }
        .brand {
            font-weight: 800;
            font-size: 1.25rem;
            letter-spacing: -0.02em;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .brand-dot {
            width: 10px;
            height: 10px;
            border-radius: 999px;
            background: var(--accent);
            box-shadow: 0 0 12px var(--accent);
        }
        .nav-links {
            display: flex;
            align-items: center;
            gap: 1rem;
            font-size: 0.92rem;
            color: var(--muted);
        }
        .nav-links a:hover { color: var(--text); }
        .btn {
            display: inline-block;
            background: var(--accent);
            color: #fff;
            border: none;
            padding: 0.55rem 1.1rem;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            transition: background 0.15s ease;
        }
        .btn:hover { background: var(--accent-hover); }
        .btn-outline {
            background: transparent;
            border: 1px solid var(--border);
            color: var(--text);
        }
        .btn-outline:hover { background: var(--card); }
        .container {
            max-width: 1100px;
            width: 100%;
            margin: 0 auto;
            padding: 1rem 1.5rem 3rem;
            flex: 1;
        }
        .alert {
            padding: 0.85rem 1rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            background: rgba(16, 185, 129, 0.14);
            border: 1px solid rgba(16, 185, 129, 0.35);
            color: #a7f3d0;
        }
        .card {
            background: rgba(30, 41, 59, 0.72);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 1.5rem;
            backdrop-filter: blur(8px);
        }
        .form-group { margin-bottom: 1rem; }
        .form-group label {
            display: block;
            margin-bottom: 0.4rem;
            font-size: 0.88rem;
            color: var(--muted);
        }
        .form-control {
            width: 100%;
            padding: 0.65rem 0.85rem;
            border-radius: 8px;
            border: 1px solid var(--border);
            background: var(--surface);
            color: var(--text);
            font-size: 0.95rem;
        }
        .form-control:focus { outline: none; border-color: var(--accent); }
        .error-text { color: #fda4af; font-size: 0.82rem; margin-top: 0.35rem; }
        footer {
            text-align: center;
            padding: 1.5rem;
            color: var(--muted);
            font-size: 0.85rem;
            border-top: 1px solid rgba(51, 65, 85, 0.45);
        }
    </style>
</head>
<body>
    <nav class="nav">
        <a href="{{ route('home') }}" class="brand">
            <span class="brand-dot"></span>
            <span>{{ $appName ?? 'BFramework' }}</span>
        </a>
        <div class="nav-links">
            <a href="{{ route('api.health') }}">API Health</a>
            @if(config('database.default') !== 'none')
            @auth
                <span>Signed in</span>
                <form method="POST" action="{{ route('logout') }}" style="display:inline;">
                    @csrf
                    <button type="submit" class="btn btn-outline">Logout</button>
                </form>
            @endauth
            @guest
                <a href="{{ route('login') }}">Login</a>
                <a href="{{ route('register') }}" class="btn">Register</a>
            @endguest
            @endif
        </div>
    </nav>

    <main class="container">
        @if(session()->hasFlash('status'))
            <div class="alert">{{ session()->getFlash('status') }}</div>
        @endif

        @yield('content')
    </main>

    <footer>
        Powered by BFramework-PHP &middot; PHP {{ PHP_VERSION }}
    </footer>
</body>
</html>
