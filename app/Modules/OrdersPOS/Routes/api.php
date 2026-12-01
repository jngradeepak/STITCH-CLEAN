<?php

use App\Modules\OrdersPOS\Http\Controllers\Api\OrderApiController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'tenant'])->prefix('v1/orders')->name('api.v1.orders.')->group(function (): void {
    Route::get('/', [OrderApiController::class, 'index'])->name('index');
    Route::post('/', [OrderApiController::class, 'store'])->name('store');
    Route::get('/{order}', [OrderApiController::class, 'show'])->name('show');
    Route::post('/{order}/payments', [OrderApiController::class, 'recordPayment'])->name('payments.store');
    Route::patch('/{order}/status', [OrderApiController::class, 'updateStatus'])->name('status.update');
});
