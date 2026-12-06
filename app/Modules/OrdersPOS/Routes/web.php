<?php

use App\Modules\OrdersPOS\Http\Controllers\Web\DeliveryController;
use App\Modules\OrdersPOS\Http\Controllers\Web\OrderController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant'])->group(function (): void {
    Route::get('/pos', [OrderController::class, 'createPos'])->name('pos.create');
    Route::post('/pos', [OrderController::class, 'storePos'])->name('pos.store');

    Route::prefix('orders')->name('orders.')->group(function (): void {
        Route::get('/', [OrderController::class, 'index'])->name('index');
        Route::get('/{order}', [OrderController::class, 'show'])->name('show');
        Route::get('/{order}/edit', [OrderController::class, 'edit'])->name('edit');
        Route::put('/{order}', [OrderController::class, 'update'])->name('update');
        Route::post('/{order}/payments', [OrderController::class, 'recordPayment'])->name('payments.store');
        Route::patch('/{order}/status', [OrderController::class, 'updateStatus'])->name('status.update');
        Route::delete('/{order}', [OrderController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('deliveries')->name('deliveries.')->group(function (): void {
        Route::get('/', [DeliveryController::class, 'index'])->name('index');
        Route::post('/{order}/assign', [DeliveryController::class, 'assign'])->name('assign');
        Route::patch('/{order}/status', [DeliveryController::class, 'updateStatus'])->name('status.update');
        Route::post('/{order}/complete', [DeliveryController::class, 'completeDelivery'])->name('complete');
    });
});
