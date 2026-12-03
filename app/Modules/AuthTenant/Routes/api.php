<?php

use App\Modules\AuthTenant\Http\Controllers\Api\AuthApiController;
use App\Modules\AuthTenant\Http\Controllers\Api\TenantApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::prefix('auth')->group(function (): void {
        Route::post('/register-shop', [AuthApiController::class, 'registerShop'])
            ->middleware('throttle:5,1')
            ->name('api.v1.auth.register-shop');
        Route::post('/login', [AuthApiController::class, 'login'])
            ->middleware('throttle:10,1')
            ->name('api.v1.auth.login');

        Route::middleware(['auth:sanctum', 'tenant'])->group(function (): void {
            Route::post('/logout', [AuthApiController::class, 'logout'])->name('api.v1.auth.logout');
            Route::get('/me', [AuthApiController::class, 'me'])->name('api.v1.auth.me');
        });
    });

    Route::middleware(['auth:sanctum', 'tenant'])->prefix('tenant')->group(function (): void {
        Route::get('/shop', [TenantApiController::class, 'showShop'])->name('api.v1.tenant.shop.show');
        Route::put('/shop', [TenantApiController::class, 'updateShop'])->name('api.v1.tenant.shop.update');
        Route::get('/branches', [TenantApiController::class, 'listBranches'])->name('api.v1.tenant.branches.index');
        Route::post('/branches', [TenantApiController::class, 'storeBranch'])->name('api.v1.tenant.branches.store');
        Route::get('/staff', [TenantApiController::class, 'listStaff'])->name('api.v1.tenant.staff.index');
        Route::post('/staff', [TenantApiController::class, 'storeStaff'])->name('api.v1.tenant.staff.store');
    });
});
