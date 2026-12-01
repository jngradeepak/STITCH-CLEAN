@extends('layouts.app')

@section('title', 'Workshop & Karigar Board')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white">Workshop &amp; Karigar Board</h1>
            <p class="mt-1 text-sm text-slate-400">Scan garment tags to update stage, assign jobs to karigars, and track progress.</p>
        </div>
        @can('wages.manage')
            <a href="{{ route('workshop.wages') }}" class="rounded-lg bg-emerald-500 px-4 py-2 text-sm font-semibold text-slate-950 hover:bg-emerald-400">
                Karigar Wage Ledger
            </a>
        @endcan
    </div>

    {{-- Fast Barcode Scan Stage Update --}}
    <div class="mt-6 rounded-2xl border border-slate-800 bg-slate-900/70 p-5">
        <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-300">Barcode / Tag Stage Update</h2>
        <form method="POST" action="{{ route('workshop.scan-stage') }}" class="mt-3 flex flex-wrap gap-3">
            @csrf
            <input type="text" name="code" placeholder="Scan tag code (e.g. ORD-1001-1/2)" required
                   class="w-full max-w-xs rounded-lg border border-slate-700 bg-slate-950 px-3.5 py-2 font-mono text-sm text-white">
            <select name="status" class="rounded-lg border border-slate-700 bg-slate-950 px-3.5 py-2 text-sm text-white">
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected($status->value === 'ready_for_delivery')>{{ $status->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-lg bg-emerald-500 px-4 py-2 text-sm font-semibold text-slate-950 hover:bg-emerald-400">
                Update Stage
            </button>
        </form>
    </div>

    <div class="mt-8 grid gap-8 lg:grid-cols-3">
        {{-- Garment Queue --}}
        <div class="space-y-4 lg:col-span-2">
            <h2 class="text-lg font-semibold text-white">Active Garment Queue</h2>
            @forelse ($pendingItems as $item)
                <div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="font-mono text-xs font-bold text-emerald-400">{{ $item->item_tag_code }}</span>
                            <span class="ml-2 font-semibold text-white">{{ $item->garment_name }} (x{{ $item->quantity }})</span>
                            <span class="ml-2 rounded bg-slate-800 px-2 py-0.5 text-xs text-slate-300">{{ str_replace('_', ' ', ucfirst($item->status)) }}</span>
                        </div>
                        <div class="text-xs text-slate-400">
                            {{ $item->order?->customer?->name }} • Due: {{ $item->order?->delivery_date?->format('d M') ?? '-' }}
                        </div>
                    </div>

                    @if (auth()->user()?->can('wages.manage') || auth()->user()?->can('orders.update_status'))
                        <form method="POST" action="{{ route('workshop.items.assign', $item) }}" class="mt-3 flex flex-wrap items-center gap-2">
                            @csrf
                            <select name="karigar_id" required class="rounded-lg border border-slate-700 bg-slate-950 px-2.5 py-1.5 text-xs text-white">
                                <option value="">Select Karigar / Worker...</option>
                                @foreach ($workers as $worker)
                                    <option value="{{ $worker->user_id }}">{{ $worker->user?->name }} ({{ str_replace('_', ' ', $worker->role_name) }})</option>
                                @endforeach
                            </select>
                            <select name="stage" class="rounded-lg border border-slate-700 bg-slate-950 px-2.5 py-1.5 text-xs text-white">
                                <option value="cutting">Cutting</option>
                                <option value="stitching" selected>Stitching</option>
                                <option value="washing">Washing / Dry Clean</option>
                                <option value="stain_treatment">Stain Treatment</option>
                                <option value="ironing">Steam Ironing</option>
                                <option value="finishing">Finishing</option>
                            </select>
                            <input type="number" step="0.01" min="0" name="wage_amount"
                                   value="{{ $item->service?->default_karigar_wage ? (float) $item->service->default_karigar_wage * $item->quantity : '' }}"
                                   placeholder="Wage"
                                   class="w-24 rounded-lg border border-slate-700 bg-slate-950 px-2.5 py-1.5 font-mono text-xs text-white">
                            <button type="submit" class="rounded-lg border border-slate-700 px-3 py-1.5 text-xs font-medium text-slate-200 hover:bg-slate-800">
                                Assign Job
                            </button>
                        </form>
                    @endif
                </div>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-800 p-8 text-center text-sm text-slate-400">
                    No active garments in workshop queue.
                </div>
            @endforelse
        </div>

        {{-- Assigned Jobs --}}
        <div class="space-y-4">
            <h2 class="text-lg font-semibold text-white">Assigned Jobs</h2>
            @forelse ($assignments as $assignment)
                <div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-4 text-sm">
                    <div class="flex items-center justify-between">
                        <span class="font-mono text-xs text-emerald-400">{{ $assignment->orderItem?->item_tag_code }}</span>
                        <span class="rounded-full px-2 py-0.5 text-xs {{ $assignment->status === 'completed' ? 'bg-emerald-500/15 text-emerald-300' : 'bg-amber-500/15 text-amber-300' }}">
                            {{ ucfirst($assignment->status) }}
                        </span>
                    </div>
                    <div class="mt-1 font-medium text-white">{{ $assignment->orderItem?->garment_name }}</div>
                    <div class="mt-0.5 text-xs text-slate-400">
                        Worker: {{ $assignment->karigar?->name }} • {{ ucfirst(str_replace('_', ' ', $assignment->stage)) }} • Wage: <span class="font-mono text-slate-200">{{ number_format((float) $assignment->wage_amount, 2) }}</span>
                    </div>
                    @if ($assignment->status !== 'completed')
                        <form method="POST" action="{{ route('workshop.assignments.complete', $assignment) }}" class="mt-3">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="w-full rounded-lg bg-emerald-500/20 px-3 py-1.5 text-xs font-semibold text-emerald-300 hover:bg-emerald-500/30">
                                Mark Completed
                            </button>
                        </form>
                    @endif
                </div>
            @empty
                <p class="text-sm text-slate-400">No assignments yet.</p>
            @endforelse
        </div>
    </div>
@endsection
