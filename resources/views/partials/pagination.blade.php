@php
    $perPageParam = $perPageParam ?? 'per_page';
    $perPage = $perPage ?? $paginator->perPage();
    $perPageOptions = $perPageOptions ?? [10, 20, 50, 100];
    $label = $label ?? 'items';
    $pageName = $paginator->getPageName();
    $preservedQuery = collect(request()->query())
        ->except([$pageName, $perPageParam])
        ->filter(fn ($value) => is_scalar($value) && (string) $value !== '');
@endphp

@if ($paginator->total() > 0)
    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 text-xs text-slate-600">
        <div class="flex flex-wrap items-center gap-3">
            <span>
                {{ __('Showing') }} <strong class="text-slate-900">{{ $paginator->firstItem() }}</strong>–<strong class="text-slate-900">{{ $paginator->lastItem() }}</strong>
                {{ __('of') }} <strong class="text-slate-900">{{ $paginator->total() }}</strong> {{ __($label) }}
            </span>

            <form method="GET" action="{{ url()->current() }}" class="inline-flex items-center gap-1.5">
                @foreach ($preservedQuery as $key => $val)
                    <input type="hidden" name="{{ $key }}" value="{{ $val }}">
                @endforeach
                <label for="{{ $perPageParam }}_{{ $pageName }}" class="text-slate-500">{{ __('Per page:') }}</label>
                <select id="{{ $perPageParam }}_{{ $pageName }}" name="{{ $perPageParam }}" onchange="this.form.submit()"
                        class="rounded-md border border-slate-300 bg-white px-2 py-1 text-xs font-medium text-slate-700">
                    @foreach ($perPageOptions as $size)
                        <option value="{{ $size }}" @selected((int) $perPage === (int) $size)>{{ $size }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        <div>
            @if ($paginator->hasPages())
                {{ $paginator->links() }}
            @else
                <span class="rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-500">
                    {{ __('Page 1 of 1') }}
                </span>
            @endif
        </div>
    </div>
@endif
