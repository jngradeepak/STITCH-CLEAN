<?php

namespace App\Modules\Reports\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class DailySalesExport implements FromArray, WithHeadings
{
    /**
     * @param  Collection<int, \App\Modules\PaymentsBilling\Models\Payment>  $payments
     */
    public function __construct(
        private readonly Collection $payments,
    ) {}

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return ['Paid At', 'Order #', 'Customer', 'Mobile', 'Payment Type', 'Mode', 'Amount'];
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    public function array(): array
    {
        return $this->payments->map(fn ($payment): array => [
            $payment->paid_at?->format('Y-m-d H:i') ?? '',
            $payment->order?->order_number ?? '',
            $payment->order?->customer?->name ?? '',
            $payment->order?->customer?->phone ?? '',
            $payment->payment_type,
            strtoupper((string) $payment->payment_mode),
            (float) $payment->amount,
        ])->values()->all();
    }
}
