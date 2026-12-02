<?php

use App\Modules\Subscriptions\Http\Controllers\Web\SubscriptionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant'])->prefix('billing')->name('billing.')->group(function (): void {
    Route::get('/', [SubscriptionController::class, 'index'])->name('index');
    Route::post('/checkout/razorpay', [SubscriptionController::class, 'initiateRazorpay'])->name('razorpay.checkout');
    Route::post('/verify/razorpay', [SubscriptionController::class, 'verifyRazorpay'])->name('razorpay.verify');
    Route::post('/checkout/stripe', [SubscriptionController::class, 'initiateStripe'])->name('stripe.checkout');
    Route::get('/success/stripe', [SubscriptionController::class, 'stripeSuccess'])->name('stripe.success');
});
