<?php

use App\Modules\Customers\Http\Controllers\Api\CustomerApiController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'tenant'])->prefix('v1/customers')->name('api.v1.customers.')->group(function (): void {
    Route::get('/', [CustomerApiController::class, 'index'])->name('index');
    Route::post('/', [CustomerApiController::class, 'store'])->name('store');
    Route::get('/{customer}', [CustomerApiController::class, 'show'])->name('show');
    Route::put('/{customer}', [CustomerApiController::class, 'update'])->name('update');
});
