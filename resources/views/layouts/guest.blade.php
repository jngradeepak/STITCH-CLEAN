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
<body class="min-h-screen bg-gradient-to-br from-blue-50 via-white to-blue-100 text-slate-900 antialiased">
    <div class="mx-auto flex min-h-screen max-w-lg flex-col justify-center px-6 py-10">
        <div class="mb-6 text-center">
            <a href="{{ url('/') }}" class="inline-flex items-center gap-2.5 text-2xl font-bold tracking-tight text-blue-950">
                <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-blue-950 text-sm font-extrabold text-white shadow-sm">S&amp;C</span>
                <span>Stitch &amp; Clean</span>
            </a>
            <p class="mt-1 text-sm text-slate-600">Tailoring, Boutique &amp; Dry Cleaning Platform</p>
        </div>

        <div class="rounded-2xl border border-blue-100 bg-white p-6 shadow-xl shadow-blue-900/5 sm:p-8">
            @yield('content')
        </div>
    </div>
</body>
</html>
