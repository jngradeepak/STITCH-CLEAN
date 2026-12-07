@extends('layouts.app')

@section('title', __('Measurement Templates'))

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">{{ __('Measurement Templates') }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ __('Configure garment measurement fields used across your counter.') }}</p>
        </div>

        <form method="POST" action="{{ route('measurements.templates.seed-defaults') }}">
            @csrf
            <button type="submit" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                {{ __('Load Default Templates') }}
            </button>
        </form>
    </div>

    <div class="mt-8 grid gap-8 lg:grid-cols-3">
        <div class="space-y-3 lg:col-span-2">
            @forelse ($templates as $template)
                <div class="rounded-2xl border border-slate-200 bg-white shadow-xs p-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <span class="font-semibold text-slate-900">{{ $template->garment_name }}</span>
                            <span class="ml-2 rounded-full bg-slate-100 px-2.5 py-0.5 text-xs text-slate-600">
                                {{ ucfirst($template->category) }} • {{ $template->unit }}
                            </span>
                        </div>
                        <form method="POST" action="{{ route('measurements.templates.toggle', $template) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="rounded-lg border border-slate-300 px-3 py-1 text-xs {{ $template->is_active ? 'text-blue-700' : 'text-slate-500' }}">
                                {{ $template->is_active ? 'Active' : 'Disabled' }}
                            </button>
                        </form>
                    </div>

                    <div class="mt-3 flex flex-wrap gap-1.5">
                        @foreach (($template->fields_json ?? []) as $field)
                            <span class="rounded-md border border-slate-200 bg-white px-2 py-0.5 text-xs text-slate-600">{{ $field }}</span>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-200 p-8 text-center text-sm text-slate-500">
                    No measurement templates yet. Click "Load Default Templates" or create one on the right.
                </div>
            @endforelse
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white shadow-xs p-6">
            <h2 class="text-base font-semibold text-slate-900">{{ __('New Garment Template') }}</h2>
            <form method="POST" action="{{ route('measurements.templates.store') }}" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label for="garment_name" class="block text-sm font-medium text-slate-600">{{ __('Garment Name') }}</label>
                    <input id="garment_name" name="garment_name" type="text" required placeholder="e.g., Sherwani"
                           class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="category" class="block text-sm font-medium text-slate-600">{{ __('Category') }}</label>
                        <select id="category" name="category"
                                class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                            <option value="gents">{{ __('Gents') }}</option>
                            <option value="ladies">{{ __('Ladies') }}</option>
                            <option value="ethnic">{{ __('Ethnic') }}</option>
                            <option value="kids">{{ __('Kids') }}</option>
                            <option value="alteration">{{ __('Alteration') }}</option>
                            <option value="other">{{ __('Other') }}</option>
                        </select>
                    </div>
                    <div>
                        <label for="unit" class="block text-sm font-medium text-slate-600">{{ __('Default Unit') }}</label>
                        <select id="unit" name="unit"
                                class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                            <option value="in">{{ __('Inches (in)') }}</option>
                            <option value="cm">{{ __('Centimeters (cm)') }}</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="fields" class="block text-sm font-medium text-slate-600">{{ __('Fields (comma or newline separated)') }}</label>
                    <textarea id="fields" name="fields" rows="4" required
                              placeholder="Length, Chest, Waist, Shoulder, Sleeve, Neck"
                              class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"></textarea>
                </div>

                <button type="submit" class="w-full rounded-lg bg-blue-950 px-4 py-2 text-sm font-semibold text-white shadow-xs hover:bg-blue-900">
                    {{ __('Create Template') }}
                </button>
            </form>
        </div>
    </div>
@endsection
