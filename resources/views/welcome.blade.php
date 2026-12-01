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
<body class="min-h-screen bg-slate-950 text-slate-100 antialiased">
    <main class="mx-auto flex min-h-screen max-w-5xl flex-col justify-center px-6 py-12">
        <div class="rounded-2xl border border-slate-800 bg-slate-900/80 p-8 shadow-xl">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-800 pb-6">
                <div>
                    <span class="inline-flex items-center rounded-full bg-emerald-500/10 px-3 py-1 text-xs font-semibold text-emerald-300 ring-1 ring-emerald-500/30">
                        Laravel {{ app()->version() }} • AuthTenant Ready
                    </span>
                    <h1 class="mt-3 text-3xl font-bold tracking-tight text-white">Stitch &amp; Clean</h1>
                    <p class="mt-1 text-sm text-slate-400">
                        Commercial Tailoring, Boutique &amp; Dry Cleaning Management Platform
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    @auth
                        <a href="{{ route('dashboard') }}" class="rounded-lg bg-emerald-500 px-4 py-2 text-sm font-semibold text-slate-950 hover:bg-emerald-400">
                            Open Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="rounded-lg border border-slate-700 px-4 py-2 text-sm font-medium text-slate-200 hover:bg-slate-800">
                            Sign In
                        </a>
                        <a href="{{ route('register') }}" class="rounded-lg bg-emerald-500 px-4 py-2 text-sm font-semibold text-slate-950 hover:bg-emerald-400">
                            Register Shop
                        </a>
                    @endauth
                </div>
            </div>

            <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach (\App\Providers\ModulesServiceProvider::MODULES as $module)
                    <div class="rounded-xl border border-slate-800 bg-slate-950/60 px-4 py-3">
                        <div class="text-xs font-medium uppercase tracking-wider text-slate-500">Module</div>
                        <div class="mt-1 font-mono text-sm font-semibold text-slate-100">{{ $module }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </main>
</body>
</html>
