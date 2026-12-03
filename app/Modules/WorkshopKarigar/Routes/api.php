<?php

use App\Modules\WorkshopKarigar\Http\Controllers\Api\WorkshopApiController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'tenant'])->prefix('v1/workshop')->name('api.v1.workshop.')->group(function (): void {
    Route::get('/board', [WorkshopApiController::class, 'board'])->name('board');
    Route::post('/items/{orderItem}/assign', [WorkshopApiController::class, 'assign'])->name('items.assign');
    Route::patch('/assignments/{assignment}/complete', [WorkshopApiController::class, 'complete'])->name('assignments.complete');
    Route::post('/scan-stage', [WorkshopApiController::class, 'scanStage'])->name('scan-stage');
    Route::get('/wages', [WorkshopApiController::class, 'wages'])->name('wages');
    Route::get('/my-wages', [WorkshopApiController::class, 'myWages'])->name('my-wages');
    Route::post('/wages/credit-monthly', [WorkshopApiController::class, 'creditMonthlySalary'])->name('wages.credit-monthly');
    Route::post('/payouts', [WorkshopApiController::class, 'storePayout'])->name('payouts.store');
});
