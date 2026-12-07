<?php

namespace App\Modules\OrdersPOS\Enums;

/**
 * Order & garment lifecycle statuses from Stitch & Clean PRD Section 4.3.
 */
enum OrderStatus: string
{
    case BOOKED = 'booked';
    case IN_CUTTING_SORTING = 'in_cutting_sorting';
    case IN_PROCESS = 'in_process';
    case TRIAL_READY = 'trial_ready';
    case FINISHING_IRONING = 'finishing_ironing';
    case READY_FOR_DELIVERY = 'ready_for_delivery';
    case DELIVERED = 'delivered';
    case REWORK = 'rework';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::BOOKED => __('Booked'),
            self::IN_CUTTING_SORTING => __('In Cutting / Sorting'),
            self::IN_PROCESS => __('In Process (Stitching / Wash)'),
            self::TRIAL_READY => __('Trial Ready'),
            self::FINISHING_IRONING => __('Finishing / Ironing'),
            self::READY_FOR_DELIVERY => __('Ready for Delivery'),
            self::DELIVERED => __('Delivered'),
            self::REWORK => __('Rework / Alteration'),
            self::CANCELLED => __('Cancelled'),
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::BOOKED => 'bg-blue-50 text-blue-700 ring-1 ring-blue-600/20',
            self::IN_CUTTING_SORTING, self::IN_PROCESS => 'bg-amber-50 text-amber-700 ring-1 ring-amber-600/20',
            self::TRIAL_READY, self::FINISHING_IRONING => 'bg-indigo-50 text-indigo-700 ring-1 ring-indigo-600/20',
            self::READY_FOR_DELIVERY => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20',
            self::DELIVERED => 'bg-slate-100 text-slate-700 ring-1 ring-slate-300',
            self::REWORK => 'bg-orange-50 text-orange-700 ring-1 ring-orange-600/20',
            self::CANCELLED => 'bg-rose-50 text-rose-700 ring-1 ring-rose-600/20',
        };
    }
}
