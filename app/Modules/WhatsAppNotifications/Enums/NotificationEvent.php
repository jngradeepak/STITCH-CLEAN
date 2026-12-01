<?php

namespace App\Modules\WhatsAppNotifications\Enums;

use App\Modules\OrdersPOS\Enums\OrderStatus;

enum NotificationEvent: string
{
    case ORDER_BOOKED = 'order_booked';
    case TRIAL_READY = 'trial_ready';
    case ORDER_READY = 'order_ready';
    case PAYMENT_REMINDER = 'payment_reminder';

    public function label(): string
    {
        return match ($this) {
            self::ORDER_BOOKED => 'Order Booked',
            self::TRIAL_READY => 'Ready for Trial',
            self::ORDER_READY => 'Ready for Delivery',
            self::PAYMENT_REMINDER => 'Payment Reminder',
        };
    }

    public static function fromOrderStatus(OrderStatus $status): ?self
    {
        return match ($status) {
            OrderStatus::BOOKED => self::ORDER_BOOKED,
            OrderStatus::TRIAL_READY => self::TRIAL_READY,
            OrderStatus::READY_FOR_DELIVERY => self::ORDER_READY,
            default => null,
        };
    }
}
