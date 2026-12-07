<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Receipt — {{ $order->order_number }}</title>
    <style>
        * { box-sizing: border-box; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; }
        body { margin: 0; padding: 16px; background: #f1f5f9; color: #0f172a; }
        .toolbar { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 16px; justify-content: center; }
        .btn { border: 1px solid #cbd5e1; background: #fff; padding: 7px 12px; border-radius: 6px; font-size: 12px; text-decoration: none; color: #0f172a; cursor: pointer; font-family: system-ui, sans-serif; }
        .btn-primary { background: #0f172a; color: #fff; border-color: #0f172a; }
        .paper { margin: 0 auto; background: #fff; padding: 12px; border: 1px solid #cbd5e1; width: {{ $width === '58mm' ? '58mm' : '80mm' }}; font-size: {{ $width === '58mm' ? '10px' : '11px' }}; }
        .center { text-align: center; }
        .divider { border-top: 1px dashed #334155; margin: 7px 0; }
        .row { display: flex; justify-content: space-between; gap: 6px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 2px 0; vertical-align: top; }
        th { border-bottom: 1px dashed #334155; text-align: left; }
        .right { text-align: right; }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none; }
            .paper { border: none; width: 100%; padding: 2mm; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button onclick="window.print()" class="btn btn-primary">Print {{ strtoupper($width) }}</button>
        <a href="{{ route('orders.receipt.thermal', ['order' => $order, 'width' => $width === '58mm' ? '80mm' : '58mm']) }}" class="btn">
            Switch to {{ $width === '58mm' ? '80mm' : '58mm' }}
        </a>
        <a href="{{ route('orders.receipt.pdf', ['order' => $order, 'format' => $width, 'download' => 1]) }}" class="btn">Download PDF</a>
        <a href="{{ route('orders.show', $order) }}" class="btn">Back to Order</a>
    </div>

    <div class="paper">
        <div class="center">
            @if ($company->logo_path)
                <img src="{{ asset('storage/' . $company->logo_path) }}" alt="{{ $company->name }}" style="max-height:38px;max-width:120px;margin:0 auto 4px;display:block;">
            @endif
            <strong style="font-size:13px;">{{ $company->name }}</strong><br>
            @if ($order->branch?->address ?? $company->address)
                <span>{{ $order->branch?->address ?? $company->address }}</span><br>
            @endif
            @if ($company->phone)
                <span>Mob: {{ $company->phone }}</span><br>
            @endif
            @if ($company->taxEnabled() && $company->gstin)
                <span>{{ $company->taxIdLabel() }}: {{ $company->gstin }}</span><br>
            @elseif (! $company->taxEnabled())
                <span>Order Receipt / Estimate</span>
            @endif
        </div>

        <div class="divider"></div>

        <div class="row"><span>Order:</span><strong>{{ $order->order_number }}</strong></div>
        <div class="row"><span>Date:</span><span>{{ $order->order_date?->format('d/m/Y') }}</span></div>
        <div class="row"><span>Delivery:</span><strong>{{ $order->delivery_date?->format('d/m/Y') ?? '-' }}</strong></div>
        @if ($order->trial_date)
            <div class="row"><span>Trial:</span><span>{{ $order->trial_date->format('d/m/Y') }}</span></div>
        @endif
        <div class="row"><span>Cust:</span><span>{{ $order->customer?->name }}</span></div>
        <div class="row"><span>Phone:</span><span>{{ $order->customer?->phone }}</span></div>

        <div class="divider"></div>

        <table>
            <thead>
                <tr>
                    <th>Item</th>
                    <th class="right">Qty</th>
                    <th class="right">Amt</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->items as $item)
                    <tr>
                        <td>
                            {{ $item->garment_name }}<br>
                            <small>{{ $item->item_tag_code }}</small>
                        </td>
                        <td class="right">{{ $item->quantity }}</td>
                        <td class="right">{{ number_format((float) $item->total_price, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="divider"></div>

        <div class="row"><span>Subtotal</span><span>{{ number_format((float) $order->subtotal, 2) }}</span></div>
        @if ((float) $order->discount > 0)
            <div class="row"><span>Discount</span><span>-{{ number_format((float) $order->discount, 2) }}</span></div>
        @endif
        @if ((float) $order->tax_amount > 0)
            <div class="row"><span>Tax ({{ $company->taxLabel() }})</span><span>{{ number_format((float) $order->tax_amount, 2) }}</span></div>
        @endif
        <div class="row"><strong>TOTAL ({{ $company->currency }})</strong><strong>{{ number_format((float) $order->total_amount, 2) }}</strong></div>
        <div class="row"><span>Paid</span><span>{{ number_format((float) $order->paid_amount, 2) }}</span></div>
        <div class="row"><strong>BALANCE DUE</strong><strong>{{ number_format((float) $order->balance_amount, 2) }}</strong></div>

        <div class="divider"></div>

        <div class="center">
            <div style="margin:6px auto;display:inline-block;">{!! $barcodeSvg !!}</div><br>
            <div style="margin:4px auto;display:inline-block;">{!! $qrSvg !!}</div><br>
            <small>Thank you! Please bring this slip at pickup.</small>
        </div>
    </div>
</body>
</html>
