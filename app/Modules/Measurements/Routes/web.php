<?php

use App\Modules\Measurements\Http\Controllers\Web\CustomerMeasurementController;
use App\Modules\Measurements\Http\Controllers\Web\MeasurementTemplateController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant'])->group(function (): void {
    Route::prefix('measurements/templates')->name('measurements.templates.')->group(function (): void {
        Route::get('/', [MeasurementTemplateController::class, 'index'])->name('index');
        Route::post('/', [MeasurementTemplateController::class, 'store'])->name('store');
        Route::post('/seed-defaults', [MeasurementTemplateController::class, 'seedDefaults'])->name('seed-defaults');
        Route::patch('/{template}/toggle', [MeasurementTemplateController::class, 'toggle'])->name('toggle');
    });

    Route::prefix('customers/{customer}/measurements')->name('customers.measurements.')->group(function (): void {
        Route::post('/', [CustomerMeasurementController::class, 'store'])->name('store');
        Route::put('/{measurement}', [CustomerMeasurementController::class, 'update'])->name('update');
        Route::delete('/{measurement}', [CustomerMeasurementController::class, 'destroy'])->name('destroy');
    });
});
