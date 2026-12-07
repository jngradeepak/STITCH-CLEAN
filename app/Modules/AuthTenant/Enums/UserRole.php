<?php

namespace App\Modules\AuthTenant\Enums;

/**
 * Roles defined in Stitch & Clean PRD Section 6.
 */
enum UserRole: string
{
    case SUPER_ADMIN = 'super_admin';
    case SHOP_OWNER = 'shop_owner';
    case COUNTER_STAFF = 'counter_staff';
    case MASTER_KARIGAR = 'master_karigar';
    case DELIVERY_STAFF = 'delivery_staff';

    public function label(): string
    {
        return match ($this) {
            self::SUPER_ADMIN => __('Super Admin'),
            self::SHOP_OWNER => __('Shop Owner'),
            self::COUNTER_STAFF => __('Counter Manager / Staff'),
            self::MASTER_KARIGAR => __('Master / Karigar'),
            self::DELIVERY_STAFF => __('Delivery Staff'),
        };
    }

    /**
     * Roles that a Shop Owner can assign within their tenant.
     *
     * @return array<int, self>
     */
    public static function shopAssignable(): array
    {
        return [
            self::SHOP_OWNER,
            self::COUNTER_STAFF,
            self::MASTER_KARIGAR,
            self::DELIVERY_STAFF,
        ];
    }

    /**
     * All permission names used across the platform.
     *
     * @return array<int, string>
     */
    public static function allPermissions(): array
    {
        return [
            'shop.manage',
            'branches.manage',
            'staff.manage',
            'customers.view',
            'customers.manage',
            'measurements.manage',
            'catalog.manage',
            'orders.create',
            'orders.view',
            'orders.update_status',
            'orders.delete',
            'payments.collect',
            'workshop.view',
            'workshop.update',
            'wages.manage',
            'delivery.manage',
            'reports.view',
        ];
    }

    /**
     * Default permissions assigned to each role inside a company.
     *
     * @return array<int, string>
     */
    public function defaultPermissions(): array
    {
        return match ($this) {
            self::SUPER_ADMIN, self::SHOP_OWNER => self::allPermissions(),
            self::COUNTER_STAFF => [
                'customers.view',
                'customers.manage',
                'measurements.manage',
                'orders.create',
                'orders.view',
                'orders.update_status',
                'payments.collect',
                'workshop.view',
            ],
            self::MASTER_KARIGAR => [
                'orders.view',
                'workshop.view',
                'workshop.update',
            ],
            self::DELIVERY_STAFF => [
                'orders.view',
                'delivery.manage',
                'payments.collect',
            ],
        };
    }
}
