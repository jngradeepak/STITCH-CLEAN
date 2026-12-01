<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name', 'Stitch & Clean'))</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 antialiased">
    <div class="mx-auto flex min-h-screen max-w-lg flex-col justify-center px-6 py-10">
        <div class="mb-6 text-center">
            <a href="{{ url('/') }}" class="inline-flex items-center gap-2 text-2xl font-bold tracking-tight text-white">
                <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-500/20 text-emerald-400 ring-1 ring-emerald-500/30">S&amp;C</span>
                <span>Stitch &amp; Clean</span>
            </a>
            <p class="mt-1 text-sm text-slate-400">Tailoring, Boutique &amp; Dry Cleaning Platform</p>
        </div>

        <div class="rounded-2xl border border-slate-800 bg-slate-900/80 p-6 shadow-xl sm:p-8">
            @yield('content')
        </div>
    </div>
</body>
</html>
