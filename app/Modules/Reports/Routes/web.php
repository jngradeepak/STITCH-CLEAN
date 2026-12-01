<?php

use App\Modules\Reports\Http\Controllers\Web\ReportController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant'])->prefix('reports')->name('reports.')->group(function (): void {
    Route::get('/', [ReportController::class, 'index'])->name('index');
    Route::get('/export/sales', [ReportController::class, 'exportSales'])->name('export.sales');
    Route::get('/export/karigars', [ReportController::class, 'exportKarigars'])->name('export.karigars');
});
