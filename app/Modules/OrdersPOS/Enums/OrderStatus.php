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
            self::BOOKED => 'Booked',
            self::IN_CUTTING_SORTING => 'In Cutting / Sorting',
            self::IN_PROCESS => 'In Process (Stitching / Wash)',
            self::TRIAL_READY => 'Trial Ready',
            self::FINISHING_IRONING => 'Finishing / Ironing',
            self::READY_FOR_DELIVERY => 'Ready for Delivery',
            self::DELIVERED => 'Delivered',
            self::REWORK => 'Rework / Alteration',
            self::CANCELLED => 'Cancelled',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::BOOKED => 'bg-sky-500/15 text-sky-300',
            self::IN_CUTTING_SORTING, self::IN_PROCESS => 'bg-amber-500/15 text-amber-300',
            self::TRIAL_READY, self::FINISHING_IRONING => 'bg-violet-500/15 text-violet-300',
            self::READY_FOR_DELIVERY => 'bg-emerald-500/20 text-emerald-300',
            self::DELIVERED => 'bg-slate-800 text-slate-300',
            self::REWORK => 'bg-orange-500/15 text-orange-300',
            self::CANCELLED => 'bg-rose-500/15 text-rose-300',
        };
    }
}
