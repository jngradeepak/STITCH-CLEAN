<?php

use App\Modules\Catalog\Http\Controllers\Web\CatalogController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant'])->prefix('catalog')->name('catalog.')->group(function (): void {
    Route::get('/', [CatalogController::class, 'index'])->name('index');
    Route::post('/categories', [CatalogController::class, 'storeCategory'])->name('categories.store');
    Route::post('/services', [CatalogController::class, 'storeService'])->name('services.store');
    Route::put('/services/{service}', [CatalogController::class, 'updateService'])->name('services.update');
    Route::delete('/services/{service}', [CatalogController::class, 'destroyService'])->name('services.destroy');
    Route::patch('/services/{service}/toggle', [CatalogController::class, 'toggleService'])->name('services.toggle');
    Route::post('/seed-defaults', [CatalogController::class, 'seedDefaults'])->name('seed-defaults');
});
