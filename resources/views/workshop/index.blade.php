@extends('layouts.app')

@section('title', 'Workshop & Karigar Board')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Workshop &amp; Karigar Board</h1>
            <p class="mt-1 text-sm text-slate-500">Scan garment tags to update stage, assign jobs to karigars, and track progress.</p>
        </div>
        @can('wages.manage')
            <a href="{{ route('workshop.wages') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-xs hover:bg-blue-700">
                Karigar Wage Ledger
            </a>
        @endcan
    </div>

    {{-- Fast Barcode Scan Stage Update --}}
    <div class="mt-6 rounded-2xl border border-slate-200 bg-white shadow-xs p-5">
        <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-600">Barcode / Tag Stage Update</h2>
        <form id="scan-stage-form" method="POST" action="{{ route('workshop.scan-stage') }}" class="mt-3 flex flex-wrap gap-3">
            @csrf
            <input id="scan-code-input" type="text" name="code" placeholder="Scan tag code (e.g. ORD-1001-1/2)" required
                   class="w-full max-w-xs rounded-lg border border-slate-300 bg-white px-3.5 py-2 font-mono text-sm text-slate-900">
            <select name="status" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected($status->value === 'ready_for_delivery')>{{ $status->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-xs hover:bg-blue-700">
                Update Stage
            </button>
            <button type="button" id="toggle-camera-scan"
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:border-blue-500">
                Scan via Camera
            </button>
        </form>
        <div id="camera-scanner-box" class="mt-4 hidden rounded-xl border border-blue-200 bg-slate-950 p-3">
            <div class="flex items-center justify-between text-xs text-slate-200">
                <span id="camera-scan-status">Starting camera...</span>
                <button type="button" id="stop-camera-scan" class="rounded bg-slate-800 px-2.5 py-1 text-xs text-white hover:bg-slate-700">
                    Close Camera
                </button>
            </div>
            <video id="camera-scan-video" class="mt-2 max-h-64 w-full rounded-lg bg-black object-cover" playsinline muted></video>
        </div>
    </div>

    <div class="mt-8 grid gap-8 lg:grid-cols-3">
        {{-- Garment Queue --}}
        <div class="space-y-4 lg:col-span-2">
            <h2 class="text-lg font-semibold text-slate-900">Active Garment Queue</h2>
            @forelse ($pendingItems as $item)
                <div class="rounded-2xl border border-slate-200 bg-white shadow-xs p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="font-mono text-xs font-bold text-blue-600">{{ $item->item_tag_code }}</span>
                            <span class="ml-2 font-semibold text-slate-900">{{ $item->garment_name }} (x{{ $item->quantity }})</span>
                            <span class="ml-2 rounded bg-slate-100 px-2 py-0.5 text-xs text-slate-600">{{ str_replace('_', ' ', ucfirst($item->status)) }}</span>
                        </div>
                        <div class="text-xs text-slate-500">
                            {{ $item->order?->customer?->name }} • Due: {{ $item->order?->delivery_date?->format('d M') ?? '-' }}
                        </div>
                    </div>

                    @if (auth()->user()?->can('wages.manage') || auth()->user()?->can('orders.update_status'))
                        <form method="POST" action="{{ route('workshop.items.assign', $item) }}" class="mt-3 flex flex-wrap items-center gap-2">
                            @csrf
                            <select name="karigar_id" required class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-900">
                                <option value="">Select Karigar / Worker...</option>
                                @foreach ($workers as $worker)
                                    <option value="{{ $worker->user_id }}">{{ $worker->user?->name }} ({{ str_replace('_', ' ', $worker->role_name) }})</option>
                                @endforeach
                            </select>
                            <select name="stage" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-900">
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
                                   class="w-24 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 font-mono text-xs text-slate-900">
                            <button type="submit" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                Assign Job
                            </button>
                        </form>
                    @endif
                </div>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-200 p-8 text-center text-sm text-slate-500">
                    No active garments in workshop queue.
                </div>
            @endforelse
        </div>

        {{-- Assigned Jobs --}}
        <div class="space-y-4">
            <h2 class="text-lg font-semibold text-slate-900">Assigned Jobs</h2>
            @forelse ($assignments as $assignment)
                <div class="rounded-2xl border border-slate-200 bg-white shadow-xs p-4 text-sm">
                    <div class="flex items-center justify-between">
                        <span class="font-mono text-xs text-blue-600">{{ $assignment->orderItem?->item_tag_code }}</span>
                        <span class="rounded-full px-2 py-0.5 text-xs {{ $assignment->status === 'completed' ? 'bg-blue-50 text-blue-700' : 'bg-amber-50 text-amber-700' }}">
                            {{ ucfirst($assignment->status) }}
                        </span>
                    </div>
                    <div class="mt-1 font-medium text-slate-900">{{ $assignment->orderItem?->garment_name }}</div>
                    <div class="mt-0.5 text-xs text-slate-500">
                        Worker: {{ $assignment->karigar?->name }} • {{ ucfirst(str_replace('_', ' ', $assignment->stage)) }} • Wage: <span class="font-mono text-slate-700">{{ number_format((float) $assignment->wage_amount, 2) }}</span>
                    </div>
                    @if ($assignment->status !== 'completed')
                        <form method="POST" action="{{ route('workshop.assignments.complete', $assignment) }}" class="mt-3">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="w-full rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-700">
                                Mark Completed
                            </button>
                        </form>
                    @endif
                </div>
            @empty
                <p class="text-sm text-slate-500">No assignments yet.</p>
            @endforelse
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
    </script>
@endsection
