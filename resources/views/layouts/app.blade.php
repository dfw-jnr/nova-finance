<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#4f46e5">
    <title>@yield('title', 'NOVA') · NOVA Finance</title>
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/icons/icon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    <link rel="stylesheet" href="/css/app.css">
</head>
<body>
@auth
<div class="shell">
    <aside class="sidebar" id="sidebar">
        <a class="brand" href="{{ route('dashboard') }}"><span class="logo">N</span> NOVA</a>
        <nav>
            @php($nav = [
                ['dashboard', 'Dashboard', '◉'], ['transactions.index', 'Transactions', '⇄'], ['accounts.index', 'Accounts', '▤'],
                ['budgets.index', 'Budgets', '◑'], ['goals.index', 'Savings goals', '★'], ['recurring.index', 'Recurring', '↻'],
                ['calendar', 'Calendar', '▦'], ['receipts.scan', 'Scan receipt', '⎙'], ['import.show', 'Import CSV', '⇪'],
                ['categories.index', 'Categories', '◈'],
            ])
            @foreach ($nav as [$route, $label, $icon])
                <a href="{{ route($route) }}" @class(['active' => request()->routeIs(str_replace('.index', '.*', $route))])><i>{{ $icon }}</i>{{ $label }}</a>
            @endforeach
        </nav>
        <form method="POST" action="{{ route('logout') }}" class="logout">@csrf<button class="link">Sign out {{ auth()->user()->name }}</button></form>
    </aside>
    <main class="content">
        <header class="topbar">
            <button class="menu" onclick="document.getElementById('sidebar').classList.toggle('open')" aria-label="Menu">☰</button>
            <h1>@yield('title')</h1>
            <div class="actions">@yield('actions')</div>
        </header>
        <div id="offline-banner" class="banner warn" hidden>You're offline. Showing the last saved version of this page.</div>
        @if (session('status'))<div class="banner ok">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="banner err">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
        @yield('content')
    </main>
</div>
<nav class="bottom-nav">
    <a href="{{ route('dashboard') }}">◉<span>Home</span></a>
    <a href="{{ route('transactions.index') }}">⇄<span>Activity</span></a>
    <a href="{{ route('transactions.create') }}" class="add">＋</a>
    <a href="{{ route('budgets.index') }}">◑<span>Budgets</span></a>
    <a href="{{ route('receipts.scan') }}">⎙<span>Scan</span></a>
</nav>
@else
<main class="auth">@yield('content')</main>
@endauth
<script src="/js/app.js" defer></script>
@stack('scripts')
</body>
</html>
