<?php

namespace App\Modules\OrdersPOS\Services;

use App\Modules\OrdersPOS\Enums\OrderStatus;
use App\Modules\OrdersPOS\Models\Order;
use App\Modules\OrdersPOS\Models\OrderStatusLog;
use App\Modules\PaymentsBilling\Models\Payment;
use App\Modules\WhatsAppNotifications\Enums\NotificationEvent;
use App\Modules\WhatsAppNotifications\Services\WhatsAppDispatcherService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Records balance payments and transitions order statuses with audit logging.
 */
class OrderStatusAndPaymentService
{
    public function __construct(
        private readonly WhatsAppDispatcherService $whatsAppDispatcher,
    ) {}
    /**
     * @param  array{amount: numeric-string|float|int, payment_mode: string, transaction_ref?: ?string}  $data
     */
    public function recordPayment(Order $order, array $data, ?int $userId = null): Payment
    {
        $amount = round((float) $data['amount'], 2);

        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => ['Payment amount must be greater than zero.'],
            ]);
        }

        return DB::transaction(function () use ($order, $data, $amount, $userId): Payment {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($lockedOrder->status === OrderStatus::CANCELLED->value) {
                throw ValidationException::withMessages([
                    'order' => ['Cannot record payment on a cancelled order.'],
                ]);
            }

            $balance = (float) $lockedOrder->balance_amount;

            if ($amount > $balance + 0.01) {
                throw ValidationException::withMessages([
                    'amount' => ["Payment exceeds remaining balance ({$balance})."],
                ]);
            }

            $applied = min($amount, $balance);
            $newPaid = round((float) $lockedOrder->paid_amount + $applied, 2);
            $newBalance = round(max(0.0, (float) $lockedOrder->total_amount - $newPaid), 2);

            $payment = Payment::query()->create([
                'order_id' => $lockedOrder->id,
                'amount' => $applied,
                'payment_mode' => $data['payment_mode'],
                'transaction_ref' => $data['transaction_ref'] ?? null,
                'payment_type' => 'balance',
                'received_by' => $userId,
                'paid_at' => now(),
            ]);

            $lockedOrder->update([
                'paid_amount' => $newPaid,
                'balance_amount' => $newBalance,
            ]);

            return $payment;
        });
    }

    public function updateStatus(
        Order $order,
        OrderStatus $nextStatus,
        ?string $rackLocation = null,
        ?string $notes = null,
        ?int $userId = null
    ): Order {
        $updated = DB::transaction(function () use ($order, $nextStatus, $rackLocation, $notes, $userId): Order {
            $previousStatus = $order->status;

            $order->update([
                'status' => $nextStatus->value,
                'rack_location' => $rackLocation !== null && trim($rackLocation) !== ''
                    ? trim($rackLocation)
                    : $order->rack_location,
            ]);

            $order->items()->update(['status' => $nextStatus->value]);

            OrderStatusLog::query()->create([
                'order_id' => $order->id,
                'from_status' => $previousStatus,
                'to_status' => $nextStatus->value,
                'changed_by' => $userId,
                'notes' => $notes,
            ]);

            return $order->fresh(['items', 'statusLogs']);
        });

        $event = NotificationEvent::fromOrderStatus($nextStatus);
        if ($event !== null) {
            $this->whatsAppDispatcher->notifyOrderEvent($updated, $event);
        }

        return $updated;
    }
}
