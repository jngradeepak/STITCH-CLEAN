<?php

use App\Http\Controllers\InstallController;
use App\Modules\Subscriptions\Models\Plan;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

Route::get('/', function () {
    $plans = collect();
    try {
        if (Schema::hasTable('plans')) {
            $plans = Plan::query()->where('is_active', true)->orderBy('price_inr')->get();
        }
    } catch (\Throwable) {
        $plans = collect();
    }

    return view('welcome', [
        'plans' => $plans,
    ]);
});

Route::prefix('install')->name('install.')->group(function (): void {
    Route::get('/', [InstallController::class, 'requirements'])->name('requirements');
    Route::get('/database', [InstallController::class, 'database'])->name('database');
    Route::post('/database', [InstallController::class, 'saveDatabase'])->name('database.save');
    Route::get('/setup', [InstallController::class, 'setup'])->name('setup');
    Route::post('/finish', [InstallController::class, 'finish'])->name('finish');
});
