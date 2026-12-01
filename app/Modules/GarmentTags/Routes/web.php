<?php

use App\Modules\GarmentTags\Http\Controllers\Web\GarmentTagController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant'])->group(function (): void {
    Route::get('/orders/{order}/tags', [GarmentTagController::class, 'printOrderTags'])->name('orders.tags.print');
    Route::get('/tags/scan', [GarmentTagController::class, 'scanLookup'])->name('tags.scan');
});
