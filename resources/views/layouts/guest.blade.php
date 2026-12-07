@php
    $website = app(\App\Modules\AuthTenant\Services\PlatformSettingsService::class)->website();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', $website['site_name'])</title>
    @if ($website['site_favicon_path'])
        <link rel="icon" href="{{ asset('storage/' . $website['site_favicon_path']) }}">
    @endif
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="min-h-screen bg-gradient-to-br from-blue-50 via-white to-blue-100 text-slate-900 antialiased">
    <div class="mx-auto flex min-h-screen max-w-lg flex-col justify-center px-6 py-10">
        <div class="mb-6 text-center">
            <a href="{{ url('/') }}" class="inline-flex items-center gap-2.5 text-2xl font-bold tracking-tight text-blue-950">
                @if ($website['site_logo_path'])
                    <img src="{{ asset('storage/' . $website['site_logo_path']) }}" alt="{{ $website['site_name'] }}"
                         class="h-10 w-auto max-w-32 rounded-xl object-contain">
                @else
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-blue-950 text-sm font-extrabold text-white shadow-sm">{{ $website['site_logo_text'] }}</span>
                @endif
                <span>{{ $website['site_name'] }}</span>
            </a>
            @if ($website['site_tagline'] !== '')
                <p class="mt-1 text-sm text-slate-600">{{ $website['site_tagline'] }}</p>
            @endif
        </div>

        @if ($website['auth_notice'] !== '')
            <div class="mb-4 rounded-xl border border-blue-200 bg-blue-50 px-4 py-2.5 text-center text-xs font-medium text-blue-800">
                {{ $website['auth_notice'] }}
            </div>
        @endif

        <div class="rounded-2xl border border-blue-100 bg-white p-6 shadow-xl shadow-blue-900/5 sm:p-8">
            @yield('content')
        </div>

        <p class="mt-6 text-center text-xs text-slate-500">
            {{ $website['footer_copyright_rendered'] }}
        </p>
    </div>
</body>
</html>
