<?php

use App\Modules\Measurements\Http\Controllers\Api\MeasurementApiController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'tenant'])->prefix('v1')->name('api.v1.')->group(function (): void {
    Route::get('/measurement-templates', [MeasurementApiController::class, 'templates'])->name('measurement-templates.index');
    Route::post('/measurement-templates', [MeasurementApiController::class, 'storeTemplate'])->name('measurement-templates.store');

    Route::get('/customers/{customer}/measurements', [MeasurementApiController::class, 'customerMeasurements'])->name('customers.measurements.index');
    Route::post('/customers/{customer}/measurements', [MeasurementApiController::class, 'storeCustomerMeasurement'])->name('customers.measurements.store');
});
