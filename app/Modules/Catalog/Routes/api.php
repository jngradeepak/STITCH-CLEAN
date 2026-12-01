<?php

use App\Modules\Catalog\Http\Controllers\Api\CatalogApiController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'tenant'])->prefix('v1/catalog')->name('api.v1.catalog.')->group(function (): void {
    Route::get('/', [CatalogApiController::class, 'index'])->name('index');
    Route::post('/categories', [CatalogApiController::class, 'storeCategory'])->name('categories.store');
    Route::post('/services', [CatalogApiController::class, 'storeService'])->name('services.store');
});
