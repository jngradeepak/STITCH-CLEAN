<?php

use App\Modules\Subscriptions\Http\Controllers\Api\SubscriptionApiController;
use App\Modules\Subscriptions\Http\Controllers\Api\WebhookController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/billing/plans', [SubscriptionApiController::class, 'plans'])->name('api.v1.billing.plans');

    Route::middleware(['auth:sanctum', 'tenant'])->prefix('billing')->name('api.v1.billing.')->group(function (): void {
        Route::get('/status', [SubscriptionApiController::class, 'status'])->name('status');
    });

    Route::prefix('webhooks')->name('api.v1.webhooks.')->group(function (): void {
        Route::post('/razorpay', [WebhookController::class, 'razorpay'])->name('razorpay');
        Route::post('/stripe', [WebhookController::class, 'stripe'])->name('stripe');
    });
});
