@extends('layouts.app')

@section('title', __('Workshop & Karigar Board'))

@section('content')
    @php
        $needsAssignmentCount = $workshopItems->filter(function ($item): bool {
            $activeJob = $item->assignments->firstWhere('status', '!=', 'completed');
            $completedJobs = $item->assignments->where('status', 'completed');

            return $activeJob === null
                && ($completedJobs->isEmpty() || $item->status === \App\Modules\OrdersPOS\Enums\OrderStatus::REWORK->value);
        })->count();

        $readyCheckCount = $workshopItems->filter(function ($item): bool {
            $activeJob = $item->assignments->firstWhere('status', '!=', 'completed');
            $completedJobs = $item->assignments->where('status', 'completed');

            return $activeJob === null
                && $completedJobs->isNotEmpty()
                && ! in_array($item->status, [
                    \App\Modules\OrdersPOS\Enums\OrderStatus::REWORK->value,
                    \App\Modules\OrdersPOS\Enums\OrderStatus::READY_FOR_DELIVERY->value,
                    \App\Modules\OrdersPOS\Enums\OrderStatus::DELIVERED->value,
                    \App\Modules\OrdersPOS\Enums\OrderStatus::CANCELLED->value,
                ], true);
        })->count();
    @endphp

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">{{ __('Workshop & Karigar Board') }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ __('Assign garments, see who is working on what, and track every worker action in one table.') }}</p>
        </div>
        @can('wages.manage')
            <a href="{{ route('workshop.wages') }}" class="rounded-lg bg-blue-950 px-4 py-2 text-sm font-semibold text-white shadow-xs hover:bg-blue-900">
                {{ __('Karigar Wage Ledger') }}
            </a>
        @endcan
    </div>

    {{-- Summary KPIs --}}
    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-500">{{ __('Needs Assignment') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-slate-900">{{ $needsAssignmentCount }}</div>
            <div class="mt-0.5 text-xs text-slate-500">{{ __('Garments waiting for a worker') }}</div>
        </div>
        <div class="rounded-2xl border border-amber-200 bg-amber-50/40 p-4 shadow-xs">
            <div class="text-xs font-medium uppercase tracking-wider text-amber-800">{{ __('In-Progress Jobs') }} ({{ $activeAssignmentsCount }})</div>
            <div class="mt-1.5 text-2xl font-bold text-amber-700">{{ $activeAssignmentsCount }}</div>
            <div class="mt-0.5 text-xs text-amber-700/80">{{ __('Currently with karigars') }}</div>
        </div>
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50/40 p-4 shadow-xs">
            <div class="text-xs font-medium uppercase tracking-wider text-emerald-800">{{ __('Completed Jobs') }} ({{ $completedAssignmentsCount }})</div>
            <div class="mt-1.5 text-2xl font-bold text-emerald-700">{{ $completedAssignmentsCount }}</div>
            <div class="mt-0.5 text-xs text-emerald-700/80">{{ $readyCheckCount }} {{ __('ready for delivery check') }}</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-500">{{ __('Shown In Table') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-slate-900">{{ $workshopItems->count() }}</div>
            <div class="mt-0.5 text-xs text-slate-500">{{ $workers->count() }} {{ __('active team member(s)') }}</div>
        </div>
    </div>

    {{-- Barcode Scan & Filters --}}
    <div class="mt-6 grid gap-4 lg:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('Barcode / Tag Stage Update') }}</h2>
            <form id="scan-stage-form" method="POST" action="{{ route('workshop.scan-stage') }}" class="mt-3 flex flex-wrap gap-2.5">
                @csrf
                <input id="scan-code-input" type="text" name="code" placeholder="{{ __('Scan tag code (e.g. ORD-1001-1/2)') }}" required
                       class="min-w-[180px] flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900">
                <select name="status" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected($status->value === 'ready_for_delivery')>{{ $status->label() }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-lg bg-blue-950 px-4 py-2 text-sm font-semibold text-white shadow-xs hover:bg-blue-900">
                    {{ __('Update Stage') }}
                </button>
                <button type="button" id="toggle-camera-scan"
                        class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:border-blue-500">
                    {{ __('Camera') }}
                </button>
            </form>
            <div id="camera-scanner-box" class="mt-3 hidden rounded-xl border border-blue-200 bg-slate-950 p-3">
                <div class="flex items-center justify-between text-xs text-slate-200">
                    <span id="camera-scan-status">Starting camera...</span>
                    <button type="button" id="stop-camera-scan" class="rounded bg-slate-800 px-2.5 py-1 text-xs text-white hover:bg-slate-700">
                        Close Camera
                    </button>
                </div>
                <video id="camera-scan-video" class="mt-2 max-h-64 w-full rounded-lg bg-black object-cover" playsinline muted></video>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-600">Search &amp; Filter</h2>
            <form method="GET" action="{{ route('workshop.index') }}" class="mt-3 flex flex-wrap gap-2.5">
                <input type="text" name="q" value="{{ $filters['q'] }}"
                       placeholder="Search tag, order #, customer, garment..."
                       class="min-w-[180px] flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                @if (! $isKarigarOnly)
                    <select name="worker_id" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                        <option value="">All Workers</option>
                        @foreach ($workers as $worker)
                            <option value="{{ $worker->user_id }}" @selected((int) $filters['worker_id'] === (int) $worker->user_id)>
                                {{ $worker->user?->name }} ({{ $worker->wageLabel() }})
                            </option>
                        @endforeach
                    </select>
                @endif
                <select name="job_status" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                    <option value="">Active Workshop</option>
                    <option value="unassigned" @selected($filters['job_status'] === 'unassigned')>Needs Assignment</option>
                    <option value="assigned" @selected($filters['job_status'] === 'assigned')>In Progress</option>
                    <option value="completed" @selected($filters['job_status'] === 'completed')>Completed by Worker</option>
                    <option value="all" @selected($filters['job_status'] === 'all')>All History (incl. Ready/Delivered)</option>
                </select>
                <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                    Filter
                </button>
                @if ($filters['q'] !== '' || $filters['worker_id'] !== null || $filters['job_status'] !== '')
                    <a href="{{ route('workshop.index') }}" class="rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">
                        Reset
                    </a>
                @endif
            </form>
        </div>
    </div>

    {{-- Single Unified Workshop Table --}}
    <div class="mt-8 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-blue-50/50 px-5 py-3.5">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Workshop Garments &amp; Assigned Jobs</h2>
                <p class="text-xs text-slate-500">One view for garment assignment, worker status, completed actions, and next steps.</p>
            </div>
            <span class="rounded-full bg-white px-3 py-1 text-xs font-semibold text-slate-700 ring-1 ring-slate-200">
                {{ $workshopItems->count() }} item(s)
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50/70 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Garment &amp; Order</th>
                        <th class="px-4 py-3">Assigned To</th>
                        <th class="px-4 py-3">Status &amp; Worker Action</th>
                        <th class="px-4 py-3">Manage / Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($workshopItems as $item)
                        @php
                            $order = $item->order;
                            $canAssign = auth()->user()?->can('wages.manage') || auth()->user()?->can('orders.update_status');
                            $canAdvance = auth()->user()?->can('workshop.update') || auth()->user()?->can('orders.update_status');
                            $activeJob = $item->assignments->firstWhere('status', '!=', 'completed');
                            $completedJobs = $item->assignments->where('status', 'completed')->sortByDesc('id');
                            $latestJob = $activeJob ?? $completedJobs->first();
                            $needsPrimaryAssign = $activeJob === null
                                && ($completedJobs->isEmpty() || $item->status === \App\Modules\OrdersPOS\Enums\OrderStatus::REWORK->value);
                            $statusEnum = \App\Modules\OrdersPOS\Enums\OrderStatus::tryFrom($item->status);
                            $latestLog = $item->statusLogs->first();
                            $isItemOpen = ! in_array($item->status, [
                                \App\Modules\OrdersPOS\Enums\OrderStatus::READY_FOR_DELIVERY->value,
                                \App\Modules\OrdersPOS\Enums\OrderStatus::DELIVERED->value,
                                \App\Modules\OrdersPOS\Enums\OrderStatus::CANCELLED->value,
                            ], true);
                            $canCompleteActive = $activeJob !== null && (
                                auth()->user()?->can('wages.manage')
                                || (auth()->user()?->can('workshop.update') && (int) $activeJob->karigar_id === (int) auth()->id())
                            );
                        @endphp
                        <tr class="hover:bg-slate-50/60">
                            {{-- Column 1: Garment & Order --}}
                            <td class="px-4 py-4 align-top">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if ($order)
                                        <a href="{{ route('orders.show', $order) }}" class="font-mono text-xs font-bold text-blue-600 hover:underline">
                                            {{ $item->item_tag_code }}
                                        </a>
                                    @else
                                        <span class="font-mono text-xs font-bold text-blue-600">{{ $item->item_tag_code }}</span>
                                    @endif
                                    @if ($order?->is_urgent)
                                        <span class="rounded bg-rose-100 px-1.5 py-0.5 text-[10px] font-semibold uppercase text-rose-700">Urgent</span>
                                    @endif
                                </div>
                                <div class="mt-0.5 font-semibold text-slate-900">
                                    {{ $item->garment_name }}
                                    <span class="text-xs font-normal text-slate-500">(x{{ $item->quantity }})</span>
                                </div>
                                <div class="mt-0.5 text-xs text-slate-500">
                                    {{ $order?->order_number }} • {{ $order?->customer?->name ?? 'Customer' }}
                                    @if ($order?->delivery_date)
                                        • Due: {{ $order->delivery_date->format('d M') }}
                                    @endif
                                </div>
                                @if ($item->instructions)
                                    <div class="mt-1.5 rounded bg-slate-100 px-2 py-1 text-[11px] text-slate-600">
                                        Note: {{ $item->instructions }}
                                    </div>
                                @endif
                            </td>

                            {{-- Column 2: Assigned To --}}
                            <td class="px-4 py-4 align-top">
                                @if ($latestJob)
                                    @php
                                        $workerWageLabel = $workerWageTypes->get($latestJob->karigar_id, 'Monthly');
                                    @endphp
                                    <div class="font-semibold text-slate-900">
                                        {{ $latestJob->karigar?->name ?? 'Worker' }}
                                        <span class="ml-1 rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">
                                            {{ $workerWageLabel }}
                                        </span>
                                    </div>
                                    <div class="mt-1 text-xs text-slate-700">
                                        Stage: <span class="font-medium">{{ ucfirst(str_replace('_', ' ', $latestJob->stage)) }}</span>
                                        •
                                        @if ((float) $latestJob->wage_amount > 0)
                                            <span class="font-mono font-semibold text-slate-800">{{ $currency }} {{ number_format((float) $latestJob->wage_amount, 2) }}</span>
                                        @else
                                            <span class="text-slate-500">Fixed Monthly</span>
                                        @endif
                                    </div>
                                    <div class="mt-0.5 text-[11px] text-slate-400">
                                        Assigned {{ $latestJob->assigned_at?->format('d M, h:i A') ?? $latestJob->created_at?->format('d M, h:i A') }}
                                    </div>
                                    @if ($item->assignments->count() > 1)
                                        <div class="mt-2 flex flex-wrap gap-1">
                                            @foreach ($item->assignments as $job)
                                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-medium {{ $job->status === 'completed' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                                    {{ $job->karigar?->name ?? 'Worker' }}: {{ ucfirst(str_replace('_', ' ', $job->stage)) }} ({{ ucfirst($job->status) }})
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                @else
                                    <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">
                                        Unassigned
                                    </span>
                                    <div class="mt-1 text-xs text-slate-400">Not assigned to any worker yet</div>
                                @endif
                            </td>

                            {{-- Column 3: Status & Worker Action --}}
                            <td class="px-4 py-4 align-top">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $statusEnum?->badgeClasses() ?? 'bg-slate-100 text-slate-600' }}">
                                        {{ $statusEnum?->label() ?? str_replace('_', ' ', ucfirst($item->status)) }}
                                    </span>
                                    @if ($activeJob)
                                        <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700 ring-1 ring-amber-600/20">
                                            In Progress
                                        </span>
                                    @elseif ($completedJobs->isNotEmpty())
                                        <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-600/20">
                                            Completed by Worker
                                        </span>
                                    @endif
                                </div>

                                <div class="mt-1.5 text-xs text-slate-700">
                                    @if ($activeJob)
                                        Assigned to <strong>{{ $activeJob->karigar?->name }}</strong> for {{ ucfirst(str_replace('_', ' ', $activeJob->stage)) }}.
                                    @elseif ($completedJobs->isNotEmpty())
                                        Karigar work completed{{ $latestJob?->completed_at ? ' on '.$latestJob->completed_at->format('d M, h:i A') : '' }}.
                                    @else
                                        Waiting for assignment.
                                    @endif
                                </div>

                                @if ($latestLog)
                                    <div class="mt-1 text-[11px] text-slate-500">
                                        Action log: {{ $latestLog->notes ?: str_replace('_', ' ', ucfirst($latestLog->to_status)) }}
                                        @if ($latestLog->changedBy)
                                            <span class="text-slate-400">• by {{ $latestLog->changedBy->name }}</span>
                                        @endif
                                    </div>
                                @endif
                            </td>

                            {{-- Column 4: Manage / Action --}}
                            <td class="px-4 py-4 align-top">
                                <div class="space-y-2">
                                    @if ($needsPrimaryAssign && $canAssign)
                                        @include('workshop._assign_form', ['item' => $item, 'workers' => $workers, 'defaultStage' => 'stitching'])
                                    @elseif ($activeJob !== null)
                                        <div class="flex flex-wrap items-center gap-2">
                                            @if ($canCompleteActive)
                                                <form method="POST" action="{{ route('workshop.assignments.complete', $activeJob) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="rounded-lg bg-blue-950 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-900">
                                                        Mark Completed
                                                    </button>
                                                </form>
                                            @endif
                                            @if ($order)
                                                <a href="{{ route('orders.show', $order) }}" class="text-xs font-medium text-blue-600 hover:underline">
                                                    View Order
                                                </a>
                                            @endif
                                        </div>
                                        @if ($canAssign)
                                            <details>
                                                <summary class="cursor-pointer text-xs font-medium text-slate-500 hover:text-blue-700">Assign another stage</summary>
                                                @include('workshop._assign_form', ['item' => $item, 'workers' => $workers, 'defaultStage' => 'finishing'])
                                            </details>
                                        @endif
                                    @elseif ($completedJobs->isNotEmpty())
                                        <div class="flex flex-wrap items-center gap-2">
                                            @if ($isItemOpen && $canAdvance)
                                                <form method="POST" action="{{ route('workshop.scan-stage') }}">
                                                    @csrf
                                                    <input type="hidden" name="code" value="{{ $item->item_tag_code }}">
                                                    <input type="hidden" name="status" value="{{ \App\Modules\OrdersPOS\Enums\OrderStatus::READY_FOR_DELIVERY->value }}">
                                                    <button type="submit" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700">
                                                        Mark Ready for Delivery
                                                    </button>
                                                </form>
                                            @endif
                                            @if ($order)
                                                <a href="{{ route('orders.show', $order) }}" class="text-xs font-medium text-blue-600 hover:underline">
                                                    View Order
                                                </a>
                                            @endif
                                        </div>
                                        @if ($isItemOpen && $canAssign)
                                            <details>
                                                <summary class="cursor-pointer text-xs font-medium text-slate-500 hover:text-blue-600">Assign next stage (Ironing / Finishing / Rework)</summary>
                                                @include('workshop._assign_form', ['item' => $item, 'workers' => $workers, 'defaultStage' => 'ironing'])
                                            </details>
                                        @endif
                                    @elseif ($order)
                                        <a href="{{ route('orders.show', $order) }}" class="text-xs font-medium text-blue-600 hover:underline">
                                            View Order &rarr;
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-10 text-center text-sm text-slate-500">
                                No active garments in workshop queue.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <script>
        (function () {
            const toggleBtn = document.getElementById('toggle-camera-scan');
            const stopBtn = document.getElementById('stop-camera-scan');
            const box = document.getElementById('camera-scanner-box');
            const video = document.getElementById('camera-scan-video');
            const statusEl = document.getElementById('camera-scan-status');
            const codeInput = document.getElementById('scan-code-input');
            let stream = null;
            let rafId = null;

            function stopCamera() {
                if (rafId) {
                    cancelAnimationFrame(rafId);
                    rafId = null;
                }
                if (stream) {
                    stream.getTracks().forEach((t) => t.stop());
                    stream = null;
                }
                box.classList.add('hidden');
            }

            async function startCamera() {
                box.classList.remove('hidden');

                if (!('BarcodeDetector' in window)) {
                    statusEl.textContent = 'Camera BarcodeDetector is not supported in this browser. Use a USB barcode scanner or enter the tag code manually.';
                    return;
                }

                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    statusEl.textContent = 'Camera access requires HTTPS or localhost.';
                    return;
                }

                try {
                    stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
                    video.srcObject = stream;
                    await video.play();
                    statusEl.textContent = 'Point camera at garment barcode or QR tag...';

                    const detector = new BarcodeDetector({ formats: ['code_128', 'qr_code', 'ean_13'] });

                    const tick = async () => {
                        if (!stream) return;
                        try {
                            const codes = await detector.detect(video);
                            if (codes.length > 0 && codes[0].rawValue) {
                                codeInput.value = codes[0].rawValue.trim();
                                stopCamera();
                                codeInput.focus();
                                return;
                            }
                        } catch (e) {
                            // Ignore transient frame decode errors
                        }
                        rafId = requestAnimationFrame(tick);
                    };

                    rafId = requestAnimationFrame(tick);
                } catch (err) {
                    statusEl.textContent = 'Unable to open camera: ' + (err.message || 'Permission denied');
                }
            }

            toggleBtn.addEventListener('click', () => {
                if (stream) {
                    stopCamera();
                } else {
                    startCamera();
                }
            });
            stopBtn.addEventListener('click', stopCamera);
        })();

        (function () {
            document.querySelectorAll('[data-assign-form]').forEach((form) => {
                const workerSelect = form.querySelector('select[name="karigar_id"]');
                const wageInput = form.querySelector('input[name="wage_amount"]');
                if (!workerSelect || !wageInput) return;

                const syncAssignWage = () => {
                    const selected = workerSelect.options[workerSelect.selectedIndex];
                    const wageType = selected ? selected.dataset.wageType : '';
                    if (wageType === 'monthly') {
                        wageInput.value = '0.00';
                        wageInput.readOnly = true;
                        wageInput.classList.add('bg-slate-100', 'text-slate-400');
                        wageInput.title = 'Monthly staff receive fixed monthly salary (no per-piece wage)';
                    } else {
                        wageInput.readOnly = false;
                        wageInput.classList.remove('bg-slate-100', 'text-slate-400');
                        wageInput.title = '';
                        if (wageInput.value === '0.00' || wageInput.value === '0') {
                            wageInput.value = wageInput.dataset.defaultWage || '';
                        }
                    }
                };

                workerSelect.addEventListener('change', syncAssignWage);
            });
        })();
    </script>
@endsection
