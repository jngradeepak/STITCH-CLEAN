<?php

use App\Modules\PaymentsBilling\Http\Controllers\Web\ReceiptController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant'])->prefix('orders/{order}/receipt')->name('orders.receipt.')->group(function (): void {
    Route::get('/thermal', [ReceiptController::class, 'thermal'])->name('thermal');
    Route::get('/pdf', [ReceiptController::class, 'pdf'])->name('pdf');
});
