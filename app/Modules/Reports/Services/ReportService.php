<?php

namespace App\Modules\Reports\Services;

use App\Modules\OrdersPOS\Enums\OrderStatus;
use App\Modules\OrdersPOS\Models\Order;
use App\Modules\OrdersPOS\Models\OrderItem;
use App\Modules\PaymentsBilling\Models\Payment;
use Carbon\Carbon;

/**
 * Aggregates shop collection, delivery schedules, and service revenue reports.
 */
class ReportService
{
    /**
     * @return array<string, mixed>
     */
    public function dailyCollection(string $fromDate, string $toDate, ?int $branchId = null, ?string $timezone = null): array
    {
        $shopTz = $timezone ?: config('app.timezone');
        $appTz = config('app.timezone');
        $start = Carbon::parse($fromDate, $shopTz)->startOfDay()->setTimezone($appTz);
        $end = Carbon::parse($toDate, $shopTz)->endOfDay()->setTimezone($appTz);

        $payments = Payment::query()
            ->with(['order.customer'])
            ->whereBetween('paid_at', [$start, $end])
            ->when(
                $branchId !== null && $branchId > 0,
                fn ($q) => $q->whereHas('order', fn ($oq) => $oq->where('branch_id', $branchId))
            )
            ->latest('paid_at')
            ->get();

        $byMode = [
            'cash' => round((float) $payments->where('payment_mode', 'cash')->sum('amount'), 2),
            'upi' => round((float) $payments->where('payment_mode', 'upi')->sum('amount'), 2),
            'card' => round((float) $payments->where('payment_mode', 'card')->sum('amount'), 2),
            'bank' => round((float) $payments->where('payment_mode', 'bank')->sum('amount'), 2),
        ];

        $byType = [
            'advance' => round((float) $payments->where('payment_type', 'advance')->sum('amount'), 2),
            'balance' => round((float) $payments->where('payment_type', 'balance')->sum('amount'), 2),
        ];

        return [
            'total_collected' => round((float) $payments->sum('amount'), 2),
            'by_mode' => $byMode,
            'by_type' => $byType,
            'payments' => $payments,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function deliverySchedule(?string $referenceDate = null, ?int $branchId = null, ?string $timezone = null): array
    {
        $tz = $timezone ?: config('app.timezone');
        $today = Carbon::parse($referenceDate ?? now($tz)->toDateString(), $tz)->toDateString();
        $tomorrow = Carbon::parse($today, $tz)->addDay()->toDateString();

        $openStatuses = array_values(array_filter(
            array_map(static fn (OrderStatus $s): string => $s->value, OrderStatus::cases()),
            static fn (string $s): bool => ! in_array($s, [OrderStatus::DELIVERED->value, OrderStatus::CANCELLED->value], true)
        ));

        return [
            'due_today' => Order::query()
                ->with('customer')
                ->whereIn('status', $openStatuses)
                ->when($branchId !== null && $branchId > 0, fn ($q) => $q->where('branch_id', $branchId))
                ->whereDate('delivery_date', $today)
                ->orderBy('order_number')
                ->get(),
            'due_tomorrow' => Order::query()
                ->with('customer')
                ->whereIn('status', $openStatuses)
                ->when($branchId !== null && $branchId > 0, fn ($q) => $q->where('branch_id', $branchId))
                ->whereDate('delivery_date', $tomorrow)
                ->orderBy('order_number')
                ->get(),
            'overdue' => Order::query()
                ->with('customer')
                ->whereIn('status', $openStatuses)
                ->when($branchId !== null && $branchId > 0, fn ($q) => $q->where('branch_id', $branchId))
                ->whereDate('delivery_date', '<', $today)
                ->orderBy('delivery_date')
                ->get(),
        ];
    }

    /**
     * @return array<string, array{items: int, revenue: float}>
     */
    public function serviceWiseRevenue(string $fromDate, string $toDate, ?int $branchId = null): array
    {
        $items = OrderItem::query()
            ->whereHas('order', function ($q) use ($fromDate, $toDate, $branchId): void {
                $q->whereNot('status', OrderStatus::CANCELLED->value)
                    ->when($branchId !== null && $branchId > 0, fn ($bq) => $bq->where('branch_id', $branchId))
                    ->whereDate('order_date', '>=', $fromDate)
                    ->whereDate('order_date', '<=', $toDate);
            })
            ->get();

        $result = [];
        foreach (['tailoring', 'dry_clean', 'alteration'] as $type) {
            $subset = $items->where('service_type', $type);
            $result[$type] = [
                'items' => (int) $subset->sum('quantity'),
                'revenue' => round((float) $subset->sum('total_price'), 2),
            ];
        }

        return $result;
    }
}
