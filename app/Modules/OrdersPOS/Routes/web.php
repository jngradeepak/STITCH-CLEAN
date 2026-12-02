<?php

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
    });
});
