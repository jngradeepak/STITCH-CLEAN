<?php

use App\Modules\GarmentTags\Http\Controllers\Api\GarmentTagApiController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'tenant'])->prefix('v1/tags')->name('api.v1.tags.')->group(function (): void {
    Route::get('/lookup', [GarmentTagApiController::class, 'lookup'])->name('lookup');
});
