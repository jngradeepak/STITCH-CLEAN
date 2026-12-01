<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Garment Tags — {{ $order->order_number }}</title>
    <style>
        * { box-sizing: border-box; font-family: system-ui, -apple-system, sans-serif; }
        body { margin: 0; padding: 16px; background: #f8fafc; color: #0f172a; }
        .toolbar { display: flex; gap: 10px; margin-bottom: 16px; }
        .btn { border: 1px solid #cbd5e1; background: #fff; padding: 8px 14px; border-radius: 6px; cursor: pointer; font-size: 13px; text-decoration: none; color: #0f172a; }
        .btn-primary { background: #0f172a; color: #fff; border-color: #0f172a; }
        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 12px; }
        .tag-card { background: #fff; border: 1.5px dashed #334155; border-radius: 8px; padding: 10px 12px; page-break-inside: avoid; }
        .shop { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #334155; }
        .row { display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; margin-top: 6px; }
        .code { font-family: monospace; font-size: 14px; font-weight: 800; }
        .garment { font-size: 13px; font-weight: 700; margin-top: 2px; }
        .meta { font-size: 11px; color: #475569; margin-top: 4px; }
        .urgent { display: inline-block; background: #dc2626; color: #fff; font-size: 9px; font-weight: 700; padding: 1px 5px; border-radius: 3px; text-transform: uppercase; }
        .barcode { margin-top: 8px; overflow: hidden; }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button onclick="window.print()" class="btn btn-primary">Print Garment Tags</button>
        <a href="{{ route('orders.show', $order) }}" class="btn">Back to Order</a>
    </div>

    <div class="grid">
        @foreach ($tags as $tag)
            @php $item = $tag['item']; @endphp
            <div class="tag-card">
                <div style="display:flex;justify-content:space-between;align-items:center;">
                    <span class="shop">{{ $company->name }}</span>
                    @if ($order->is_urgent)
                        <span class="urgent">Urgent</span>
                    @endif
                </div>

                <div class="row">
                    <div>
                        <div class="code">{{ $item->item_tag_code }}</div>
                        <div class="garment">{{ $item->garment_name }} (x{{ $item->quantity }})</div>
                        <div class="meta">
                            {{ $order->customer?->name }} • {{ $order->customer?->phone }}<br>
                            Service: {{ str_replace('_', ' ', ucfirst($item->service_type)) }}<br>
                            Due: {{ $order->delivery_date?->format('d M Y') ?? '-' }}
                            @if ($order->rack_location) • Rack: {{ $order->rack_location }} @endif
                        </div>
                    </div>
                    <div>{!! $tag['qr_svg'] !!}</div>
                </div>

                @if ($item->stain_notes)
                    <div class="meta" style="color:#b45309;">Stain: {{ $item->stain_notes }}</div>
                @endif

                <div class="barcode">{!! $tag['barcode_svg'] !!}</div>
            </div>
        @endforeach
    </div>
</body>
</html>
