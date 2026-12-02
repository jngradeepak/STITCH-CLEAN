<?php

namespace App\Providers;

use App\Modules\AuthTenant\Services\PlatformSettingsService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(PlatformSettingsService $platformSettings): void
    {
        $platformSettings->applyToConfig();
    }
}
