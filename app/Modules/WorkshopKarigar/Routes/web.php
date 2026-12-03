<?php

use App\Modules\WorkshopKarigar\Http\Controllers\Web\WorkshopController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant'])->prefix('workshop')->name('workshop.')->group(function (): void {
    Route::get('/', [WorkshopController::class, 'index'])->name('index');
    Route::post('/items/{orderItem}/assign', [WorkshopController::class, 'assign'])->name('items.assign');
    Route::patch('/assignments/{assignment}/complete', [WorkshopController::class, 'complete'])->name('assignments.complete');
    Route::post('/scan-stage', [WorkshopController::class, 'scanStage'])->name('scan-stage');
    Route::get('/wages', [WorkshopController::class, 'wages'])->name('wages');
    Route::get('/my-wages', [WorkshopController::class, 'myWages'])->name('my-wages');
    Route::post('/wages/credit-monthly', [WorkshopController::class, 'creditMonthlySalary'])->name('wages.credit-monthly');
    Route::post('/payouts', [WorkshopController::class, 'storePayout'])->name('payouts.store');
});
