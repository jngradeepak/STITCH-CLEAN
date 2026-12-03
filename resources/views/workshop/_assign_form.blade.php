@php
    $defaultStage = $defaultStage ?? 'stitching';
@endphp
<form method="POST" action="{{ route('workshop.items.assign', $item) }}" class="mt-3 flex flex-wrap items-center gap-2">
    @csrf
    <select name="karigar_id" required class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-900">
        <option value="">Select Karigar / Worker...</option>
        @foreach ($workers as $worker)
            <option value="{{ $worker->user_id }}">{{ $worker->user?->name }} ({{ str_replace('_', ' ', $worker->role_name) }})</option>
        @endforeach
    </select>
    <select name="stage" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-900">
        <option value="cutting" @selected($defaultStage === 'cutting')>Cutting</option>
        <option value="stitching" @selected($defaultStage === 'stitching')>Stitching</option>
        <option value="washing" @selected($defaultStage === 'washing')>Washing / Dry Clean</option>
        <option value="stain_treatment" @selected($defaultStage === 'stain_treatment')>Stain Treatment</option>
        <option value="ironing" @selected($defaultStage === 'ironing')>Steam Ironing</option>
        <option value="finishing" @selected($defaultStage === 'finishing')>Finishing</option>
    </select>
    <input type="number" step="0.01" min="0" name="wage_amount"
           value="{{ $item->service?->default_karigar_wage ? (float) $item->service->default_karigar_wage * $item->quantity : '' }}"
           placeholder="Wage"
           class="w-24 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 font-mono text-xs text-slate-900">
    <button type="submit" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
        Assign Job
    </button>
</form>
