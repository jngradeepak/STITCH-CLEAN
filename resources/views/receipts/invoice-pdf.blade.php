<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $order->order_number }} — {{ strtoupper($format) }}</title>
    <style>
        @page { margin: {{ in_array($format, ['58mm', '80mm'], true) ? '8px' : '24px' }}; }
        body { font-family: DejaVu Sans, sans-serif; color: #0f172a; font-size: {{ $format === '58mm' ? '8px' : ($format === '80mm' ? '9px' : '11px') }}; margin: 0; }
        .center { text-align: center; }
        .right { text-align: right; }
        .header { border-bottom: 1px dashed #334155; padding-bottom: 8px; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { padding: 4px 2px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        th { text-align: left; font-weight: 700; border-bottom: 1px solid #334155; }
        .summary { margin-top: 10px; width: 100%; }
        .summary td { border: none; padding: 2px 0; }
        .codes { margin-top: 12px; text-align: center; }
    </style>
</head>
<body>
    <div class="header {{ in_array($format, ['58mm', '80mm'], true) ? 'center' : '' }}">
        @php
            $logoFullPath = null;
            if ($company->logo_path) {
                $publicDisk = \Illuminate\Support\Facades\Storage::disk('public');
                if ($publicDisk->exists($company->logo_path)) {
                    $logoFullPath = $publicDisk->path($company->logo_path);
                } elseif (file_exists(public_path('storage/' . $company->logo_path))) {
                    $logoFullPath = public_path('storage/' . $company->logo_path);
                }
            }
        @endphp
        @if ($logoFullPath)
            <img src="{{ $logoFullPath }}" alt="{{ $company->name }}" style="max-height:42px;max-width:140px;margin-bottom:4px;"><br>
        @endif
        <strong style="font-size: {{ in_array($format, ['58mm', '80mm'], true) ? '11px' : '16px' }};">{{ $company->name }}</strong><br>
        @if ($order->branch?->address ?? $company->address)
            <span>{{ $order->branch?->address ?? $company->address }}</span><br>
        @endif
        @if ($company->phone)
            <span>Phone: {{ $company->phone }}</span><br>
        @endif
        <span>{{ $company->taxEnabled() ? 'Tax Invoice' . ($company->gstin ? ' • ' . $company->taxIdLabel() . ': ' . $company->gstin : '') : 'Order Receipt / Estimate' }}</span>
    </div>

    <table style="margin-top:0;">
        <tr>
            <td style="border:none;">
                <strong>Order #:</strong> {{ $order->order_number }}<br>
                <strong>Order Date:</strong> {{ $order->order_date?->format('d M Y') }}<br>
                <strong>Delivery Date:</strong> {{ $order->delivery_date?->format('d M Y') ?? '-' }}
            </td>
            <td style="border:none;" class="right">
                <strong>Customer:</strong> {{ $order->customer?->name }}<br>
                <strong>Mobile:</strong> {{ $order->customer?->phone }}<br>
                <strong>Status:</strong> {{ $order->statusEnum()->label() }}
            </td>
        </tr>
    </table>

    <table>
        <thead>
            <tr>
                <th>Garment / Tag</th>
                <th class="right">Qty</th>
                <th class="right">Rate</th>
                <th class="right">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>
                        <strong>{{ $item->garment_name }}</strong><br>
                        <small>{{ $item->item_tag_code }}</small>
                    </td>
                    <td class="right">{{ $item->quantity }}</td>
                    <td class="right">{{ number_format((float) $item->unit_price + (float) $item->addon_price, 2) }}</td>
                    <td class="right">{{ number_format((float) $item->total_price, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="summary">
        <tr>
            <td>Subtotal</td>
            <td class="right">{{ $company->currency }} {{ number_format((float) $order->subtotal, 2) }}</td>
        </tr>
        @if ((float) $order->discount > 0)
            <tr>
                <td>Discount</td>
                <td class="right">-{{ $company->currency }} {{ number_format((float) $order->discount, 2) }}</td>
            </tr>
        @endif
        @if ((float) $order->tax_amount > 0)
            <tr>
                <td>Tax ({{ $company->taxLabel() }})</td>
                <td class="right">{{ $company->currency }} {{ number_format((float) $order->tax_amount, 2) }}</td>
            </tr>
        @endif
        <tr>
            <td><strong>Total</strong></td>
            <td class="right"><strong>{{ $company->currency }} {{ number_format((float) $order->total_amount, 2) }}</strong></td>
        </tr>
        <tr>
            <td>Paid</td>
            <td class="right">{{ $company->currency }} {{ number_format((float) $order->paid_amount, 2) }}</td>
        </tr>
        <tr>
            <td><strong>Balance Due</strong></td>
            <td class="right"><strong>{{ $company->currency }} {{ number_format((float) $order->balance_amount, 2) }}</strong></td>
        </tr>
    </table>

    <div class="codes">
        <img src="{{ $barcodeUri }}" alt="Barcode" style="max-width: 100%; height: 32px;"><br>
        <img src="{{ $qrUri }}" alt="QR" style="width: 64px; height: 64px; margin-top: 6px;"><br>
        <small>Thank you for choosing {{ $company->name }}.</small>
    </div>
</body>
</html>
