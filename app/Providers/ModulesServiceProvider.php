<?php

namespace App\Providers;

use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Registers core multi-tenant context and modular monolith bindings.
 */
class ModulesServiceProvider extends ServiceProvider
{
    /**
     * Domain modules defined in the Stitch & Clean PRD.
     *
     * @var array<int, string>
     */
    public const MODULES = [
        'AuthTenant',
        'Customers',
        'Measurements',
        'Catalog',
        'OrdersPOS',
        'GarmentTags',
        'WorkshopKarigar',
        'PaymentsBilling',
        'WhatsAppNotifications',
        'Reports',
        'Subscriptions',
    ];

    public function register(): void
    {
        $this->app->scoped(TenantContext::class, fn () => new TenantContext());
    }

    public function boot(): void
    {
        foreach (self::MODULES as $module) {
            $webRoutes = app_path("Modules/{$module}/Routes/web.php");
            if (file_exists($webRoutes)) {
                Route::middleware('web')->group($webRoutes);
            }

            $apiRoutes = app_path("Modules/{$module}/Routes/api.php");
            if (file_exists($apiRoutes)) {
                Route::prefix('api')->middleware('api')->group($apiRoutes);
            }
        }
    }
}
