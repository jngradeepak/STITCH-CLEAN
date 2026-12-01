<?php

use App\Modules\Reports\Http\Controllers\Api\ReportApiController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'tenant'])->prefix('v1/reports')->name('api.v1.reports.')->group(function (): void {
    Route::get('/summary', [ReportApiController::class, 'summary'])->name('summary');
});
