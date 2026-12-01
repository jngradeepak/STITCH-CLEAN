<?php

use App\Modules\Subscriptions\Http\Controllers\Web\SubscriptionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant'])->prefix('billing')->name('billing.')->group(function (): void {
    Route::get('/', [SubscriptionController::class, 'index'])->name('index');
    Route::post('/subscribe', [SubscriptionController::class, 'subscribe'])->name('subscribe');
});
