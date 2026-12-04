<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'InstaWeb') · AI Builds My Website</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-soft font-sans text-ink antialiased">
    <header class="sticky top-0 z-30 border-b border-slate-200/70 bg-white/80 backdrop-blur">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
            <a href="{{ route('home') }}" class="flex items-center gap-2 text-lg font-bold">
                <span class="grid h-8 w-8 place-items-center rounded-lg bg-brand-600 text-white">⚡</span>
                InstaWeb
            </a>
            <nav class="flex items-center gap-2">
                <a href="{{ route('sites.index') }}" class="btn btn-ghost">My sites</a>
                <a href="{{ route('sites.create') }}" class="btn btn-primary">New site</a>
            </nav>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-8">
        @if (session('status'))
            <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif
        @yield('content')
    </main>

    <footer class="py-8 text-center text-xs text-slate-400">InstaWeb · Facts in, website out. Nothing invented.</footer>
</body>
</html>
