<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'Stitch & Clean') }}</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="min-h-screen bg-gradient-to-br from-blue-50 via-white to-blue-100 text-slate-900 antialiased">
    <main class="mx-auto flex min-h-screen max-w-5xl flex-col justify-center px-6 py-12">
        <div class="rounded-2xl border border-blue-100 bg-white p-8 shadow-xl shadow-blue-900/5">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-6">
                <div>
                    <span class="inline-flex items-center rounded-full border border-blue-200 bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">
                        Laravel {{ app()->version() }} • AuthTenant Ready
                    </span>
                    <h1 class="mt-3 text-3xl font-bold tracking-tight text-blue-950">Stitch &amp; Clean</h1>
                    <p class="mt-1 text-sm text-slate-600">
                        Commercial Tailoring, Boutique &amp; Dry Cleaning Management Platform
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    @auth
                        <a href="{{ route('dashboard') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-700">
                            Open Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                            Sign In
                        </a>
                        <a href="{{ route('register') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-700">
                            Register Shop
                        </a>
                    @endauth
                </div>
            </div>

            <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach (\App\Providers\ModulesServiceProvider::MODULES as $module)
                    <div class="rounded-xl border border-blue-100 bg-blue-50/40 px-4 py-3">
                        <div class="text-xs font-medium uppercase tracking-wider text-blue-600">Module</div>
                        <div class="mt-1 font-mono text-sm font-semibold text-slate-900">{{ $module }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </main>
</body>
</html>
