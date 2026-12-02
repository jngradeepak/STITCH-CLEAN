@extends('layouts.guest')

@section('title', 'Installer Step 1 — Server Requirements')

@section('content')
    <div class="mb-4 flex items-center justify-between text-xs font-semibold uppercase tracking-wider text-blue-700">
        <span>Step 1 of 3</span>
        <span>Server Check</span>
    </div>

    <h1 class="text-xl font-bold text-slate-900">Stitch &amp; Clean Web Installer</h1>
    <p class="mt-1 text-sm text-slate-500">Verify PHP version, extensions, and directory permissions before configuring the database.</p>

    <div class="mt-5 space-y-2">
        <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">PHP &amp; Extensions (Current: {{ $phpVersion }})</div>
        <div class="divide-y divide-slate-200 rounded-xl border border-slate-200 bg-slate-50/50 text-xs">
            @foreach ($requirements as $label => $ok)
                <div class="flex items-center justify-between px-3 py-2">
                    <span class="text-slate-700">{{ $label }}</span>
                    <span class="font-semibold {{ $ok ? 'text-emerald-600' : 'text-rose-600' }}">{{ $ok ? 'OK' : 'Missing' }}</span>
                </div>
            @endforeach
        </div>
    </div>

    <div class="mt-4 space-y-2">
        <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Writable Paths</div>
        <div class="divide-y divide-slate-200 rounded-xl border border-slate-200 bg-slate-50/50 text-xs">
            @foreach ($permissions as $path => $ok)
                <div class="flex items-center justify-between px-3 py-2">
                    <span class="font-mono text-slate-700">{{ $path }}</span>
                    <span class="font-semibold {{ $ok ? 'text-emerald-600' : 'text-rose-600' }}">{{ $ok ? 'Writable' : 'Not Writable' }}</span>
                </div>
            @endforeach
        </div>
    </div>

    <div class="mt-6">
        @if ($allPassed)
            <a href="{{ route('install.database') }}"
               class="block w-full rounded-lg bg-blue-600 px-4 py-2.5 text-center text-sm font-semibold text-white shadow-xs hover:bg-blue-700">
                Continue to Database Setup &rarr;
            </a>
        @else
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700">
                Please fix the missing requirements above and refresh this page.
            </div>
        @endif
    </div>
@endsection
