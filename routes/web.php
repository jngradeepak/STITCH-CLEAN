<?php

use App\Http\Controllers\InstallController;
use App\Http\Controllers\PublicStorageController;
use App\Modules\OrdersPOS\Http\Controllers\Web\PublicOrderTrackingController;
use App\Modules\Subscriptions\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

Route::get('/', function () {
    $plans = collect();
    try {
        if (Schema::hasTable('plans')) {
            $plans = Plan::query()->where('is_active', true)->orderedByPrice()->get();
        }
    } catch (Throwable) {
        $plans = collect();
    }

    return view('welcome', [
        'plans' => $plans,
    ]);
});

Route::get('/track/{order}/{token}', [PublicOrderTrackingController::class, 'show'])
    ->name('orders.public-track');

Route::post('/locale', function (Request $request) {
    $locale = $request->string('locale')->toString();
    if (in_array($locale, ['en', 'hi'], true)) {
        $request->session()->put('locale', $locale);
    }

    return back();
})->name('locale.switch');

Route::prefix('install')->name('install.')->group(function (): void {
    Route::get('/', [InstallController::class, 'requirements'])->name('requirements');
    Route::get('/database', [InstallController::class, 'database'])->name('database');
    Route::post('/database', [InstallController::class, 'saveDatabase'])->name('database.save');
    Route::get('/setup', [InstallController::class, 'setup'])->name('setup');
    Route::post('/finish', [InstallController::class, 'finish'])->name('finish');
});

Route::get('/storage/{path}', [PublicStorageController::class, 'show'])
    ->where('path', '.*')
    ->name('storage.public');
