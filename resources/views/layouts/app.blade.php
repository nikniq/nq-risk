<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name'))</title>
    <meta name="theme-color" content="#171d19">
    <link rel="icon" href="/icon.svg" type="image/svg+xml">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="/icon.svg">
    <style>
        :root { color-scheme: dark; font-family: Inter, ui-sans-serif, system-ui, sans-serif; background: #101511; color: #f0eee3; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; background: radial-gradient(ellipse at 75% 0%, #243229 0, #101511 48rem); }
        a { color: #d3b86e; text-decoration: none; }
        a:hover { color: #f1d991; }
        .shell { width: min(1120px, calc(100% - 40px)); margin: 0 auto; }
        header { height: 82px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #ffffff18; }
        .brand { display: flex; align-items: center; gap: 12px; color: #f0eee3; font-weight: 800; letter-spacing: .12em; }
        .brand-mark { display: grid; place-items: center; width: 36px; height: 36px; color: #131811; background: #d3b86e; border-radius: 50%; font-size: 15px; }
        .nav { display: flex; gap: 20px; align-items: center; }
        main { padding: 64px 0 90px; }
        .eyebrow { color: #d3b86e; text-transform: uppercase; letter-spacing: .18em; font-size: 12px; font-weight: 700; }
        h1 { font-size: clamp(36px, 7vw, 68px); line-height: 1.02; letter-spacing: -.045em; margin: 14px 0 18px; }
        h2 { margin: 0 0 12px; font-size: 26px; }
        p { color: #b7b9ac; line-height: 1.7; }
        .hero { max-width: 720px; padding: 55px 0 72px; }
        .hero p { max-width: 560px; font-size: 17px; }
        .actions { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 28px; }
        .button { display: inline-flex; align-items: center; justify-content: center; min-height: 46px; padding: 0 18px; border: 1px solid #ffffff29; border-radius: 8px; color: #f0eee3; font-weight: 700; background: #ffffff08; cursor: pointer; font: inherit; }
        .button:hover { border-color: #d3b86e; color: #f1d991; }
        .button.primary { border-color: #d3b86e; color: #171a13; background: #d3b86e; }
        .button.primary:hover { background: #e4ce8d; }
        .card { width: min(460px, 100%); margin: 10px auto 0; padding: 32px; border: 1px solid #ffffff1c; border-radius: 14px; background: #171d19e8; box-shadow: 0 24px 80px #0005; }
        .field { margin: 18px 0; }
        label { display: block; margin-bottom: 8px; color: #d6d7ce; font-size: 14px; font-weight: 600; }
        input { width: 100%; padding: 12px 13px; border: 1px solid #ffffff25; border-radius: 7px; color: #f0eee3; background: #0e130f; font: inherit; }
        input:focus { outline: 2px solid #d3b86e; border-color: transparent; }
        .card .button { width: 100%; }
        kbd { padding: 1px 6px; border: 1px solid #ffffff30; border-bottom-width: 2px; border-radius: 4px; font: 700 11px/1.4 ui-monospace, monospace; color: #f0eee3; }
        .separator { display: flex; align-items: center; gap: 12px; margin: 22px 0; color: #92978d; font-size: 12px; text-transform: uppercase; letter-spacing: .13em; }
        .separator::before, .separator::after { content: ''; flex: 1; height: 1px; background: #ffffff20; }
        .social { display: grid; gap: 10px; }
        .errors { padding: 12px 14px; border: 1px solid #bd5b49; border-radius: 8px; color: #ffc1b5; background: #bd5b4918; }
        .errors ul { margin: 0; padding-left: 20px; }
        .status { padding: 12px 14px; border: 1px solid #859b63; border-radius: 8px; color: #d4e5b3; background: #859b6318; }
        .small { color: #a7aa9e; font-size: 14px; }
        .board { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; margin-top: 34px; }
        .territory { min-height: 130px; padding: 20px; border: 1px solid #ffffff22; border-radius: 12px; background: linear-gradient(145deg, #25352a, #171d19); }
        .territory strong { display: block; margin-bottom: 8px; color: #e8dfbf; }
        .campaign-row { display: flex; flex-direction: column; padding: 8px 0; border-bottom: 1px solid #ffffff12; }
        .select { width: 100%; padding: 12px 13px; border: 1px solid #ffffff25; border-radius: 7px; color: #f0eee3; background: #0e130f; font: inherit; }
        .sheet { padding: 22px; border: 1px solid #ffffff1c; border-radius: 12px; background: #171d19e8; margin-bottom: 16px; }
        .sheet h2 { font-size: 19px; }
        .grid2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 16px; align-items: start; }
        .statgrid { display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 12px; margin: 18px 0; }
        .stat { padding: 16px; border: 1px solid #ffffff1c; border-radius: 10px; background: #ffffff06; }
        .stat b { display: block; font-size: 30px; color: #f1d991; line-height: 1.1; }
        .stat span { color: #a7aa9e; font-size: 13px; }
        .table { width: 100%; border-collapse: collapse; font-size: 14px; }
        .table th { text-align: left; color: #a7aa9e; font-weight: 600; font-size: 12px; text-transform: uppercase; letter-spacing: .08em; padding: 8px 10px; border-bottom: 1px solid #ffffff22; }
        .table td { padding: 10px; border-bottom: 1px solid #ffffff10; vertical-align: middle; }
        .table-wrap { overflow-x: auto; }
        .tag { display: inline-block; padding: 2px 8px; border-radius: 99px; font-size: 12px; font-weight: 700; border: 1px solid #ffffff30; color: #d6d7ce; }
        .tag.good { border-color: #859b63; color: #d4e5b3; } .tag.bad { border-color: #bd5b49; color: #ffc1b5; } .tag.gold { border-color: #d3b86e; color: #f1d991; }
        .inline { display: inline; } .btn-sm { min-height: 32px; padding: 0 12px; font-size: 13px; }
        .button.danger { border-color: #bd5b49; color: #ffc1b5; }
        .tabs { display: flex; gap: 6px; margin: 0 0 18px; flex-wrap: wrap; }
        .tabs a { padding: 8px 14px; border-radius: 8px; color: #d6d7ce; text-decoration: none; border: 1px solid transparent; }
        .tabs a.on { border-color: #d3b86e; color: #f1d991; }
        .pager { display: flex; gap: 12px; margin-top: 14px; }
        footer { padding: 20px 0 34px; border-top: 1px solid #ffffff18; color: #838a7e; font-size: 13px; }
        @media (max-width: 650px) { header { gap: 12px; } .nav { gap: 8px 14px; flex-wrap: wrap; justify-content: flex-end; } .nav .button { min-height: 38px; padding: 0 12px; } .brand span:last-child { display: none; } .shell { width: min(100% - 28px, 1120px); } main { padding-top: 38px; } .card { padding: 24px; } .board { grid-template-columns: 1fr; } }
    </style>
    @stack('head')
</head>
<body>
    <div class="shell">
        <header>
            <a class="brand" href="{{ route('home') }}"><span class="brand-mark">N</span><span>{{ config('app.name', 'NQ RISK') }}</span></a>
            <nav class="nav">
                @auth
                    <a href="{{ route('game') }}">Play</a>
                    <a href="{{ route('how-to-play') }}">Rules</a>
                    <a href="{{ route('leaderboard') }}">Leaders</a>
                    @if (auth()->user()->is_admin)<a href="{{ route('admin.dashboard') }}">Admin</a>@endif
                    <a href="{{ route('profile') }}">{{ auth()->user()->name }}</a>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="button" type="submit">Sign out</button></form>
                @else
                    <a href="{{ route('game') }}">Play</a>
                    <a href="{{ route('how-to-play') }}">Rules</a>
                    <a href="{{ route('leaderboard') }}">Leaders</a>
                    <a href="{{ route('login') }}">Sign in</a>
                    <a class="button primary" href="{{ route('register') }}">Create account</a>
                @endauth
            </nav>
        </header>
        <main>@yield('content')</main>
        <footer>Plan carefully. Hold your ground. The world is yours to shape.</footer>
    </div>
</body>
</html>
