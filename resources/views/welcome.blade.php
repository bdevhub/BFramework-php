<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to BFramework</title>
    <style>
        :root { color-scheme: light dark; --bg:#faf9f6; --surface:#fff; --ink:#242321; --muted:#73716a; --line:#e9e6df; --accent:#ec4937; }
        * { box-sizing:border-box; }
        body { margin:0; background:var(--bg); color:var(--ink); font-family:ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif; }
        a { color:inherit; text-decoration:none; }
        a:focus-visible { outline:2px solid var(--accent); outline-offset:5px; }
        header, footer { max-width:1120px; margin:auto; padding:28px 32px; display:flex; justify-content:space-between; align-items:center; gap:16px; }
        .brand { font-weight:700; letter-spacing:-.04em; font-size:24px; }
        .brand span { color:var(--accent); }
        .status { font-size:12px; color:var(--muted); }
        .status::before { content:""; display:inline-block; width:7px; height:7px; border-radius:50%; background:#38a572; margin-right:8px; }
        main { max-width:1056px; margin:9vh auto; display:grid; grid-template-columns:1.1fr 1fr; border:1px solid var(--line); border-radius:14px; overflow:hidden; background:var(--surface); box-shadow:0 12px 60px #24232106; }
        .content { padding:64px 48px; }
        .eyebrow { text-transform:uppercase; font-size:11px; letter-spacing:.17em; color:var(--muted); font-weight:600; }
        h1 { font-size:clamp(30px,4vw,46px); line-height:1.15; font-weight:550; letter-spacing:-.045em; margin:20px 0 16px; }
        p { font-size:14px; line-height:1.8; color:var(--muted); max-width:340px; }
        ol { list-style:none; padding:0; margin:32px 0; counter-reset:steps; }
        li { counter-increment:steps; display:flex; align-items:center; gap:14px; margin:18px 0; font-size:13px; }
        li::before { content:counter(steps); border:1px solid var(--line); border-radius:50%; width:25px; height:25px; display:grid; place-items:center; color:var(--muted); flex-shrink:0; }
        code { font-family:ui-monospace,SFMono-Regular,Consolas,monospace; font-size:12px; color:var(--accent); overflow-wrap:anywhere; }
        .button { display:inline-flex; background:var(--ink); color:var(--surface); padding:12px 18px; font-size:12px; border-radius:6px; }
        .art { min-height:420px; padding:48px; background:#fff0eb; display:flex; flex-direction:column; align-items:center; justify-content:center; position:relative; overflow:hidden; }
        .art::before, .art::after { content:""; position:absolute; width:360px; height:360px; border:1px solid #ec493728; transform:rotate(-32deg); border-radius:52px; }
        .art::after { width:440px; height:440px; }
        .monogram { position:relative; font-size:180px; font-weight:750; color:var(--accent); line-height:1; letter-spacing:-.1em; padding-right:.1em; }
        .caption { z-index:1; color:#b84434; font-size:11px; text-transform:uppercase; letter-spacing:.2em; margin-top:24px; }
        footer { color:var(--muted); font-size:11px; }
        @media (prefers-color-scheme:dark) { :root { --bg:#121211; --surface:#1b1b19; --ink:#f2f0e9; --muted:#a3a198; --line:#32322c; } .art { background:#2b1916; } }
        @media (max-width:760px) { header,footer { padding:24px; } main { margin:24px; grid-template-columns:1fr; } .content { padding:36px 28px; } .art { min-height:230px; grid-row:1; } .monogram { font-size:120px; } footer { flex-wrap:wrap; } }
    </style>
</head>
<body>
    <header>
        <a href="{{ route('home') }}" class="brand"><span>B</span>Framework</a>
        <span class="status">Your application is ready</span>
    </header>
    <main>
        <section class="content">
            <div class="eyebrow">A fresh start</div>
            <h1>Let's build<br>something great.</h1>
            <p>Welcome to your new BFramework application. Start with a route and make it your own.</p>
            <ol>
                <li><span>Define your first route in <code>routes/web.php</code></span></li>
                <li><span>Edit this page in <code>resources/views/welcome.blade.php</code></span></li>
            </ol>
            <a class="button" href="{{ route('api.health') }}">Check your application &nbsp; ↗</a>
        </section>
        <div class="art" aria-hidden="true">
            <div class="monogram">B</div>
            <div class="caption">Small beginnings. Endless possibilities.</div>
        </div>
    </main>
    <footer>
        <span>BFramework v{{ $version }} &middot; PHP {{ $phpVersion }}</span>
        <span>Made for your next idea.</span>
    </footer>
</body>
</html>
