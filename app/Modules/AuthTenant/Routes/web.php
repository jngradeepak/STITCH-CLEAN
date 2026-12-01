<?php

use App\Modules\AuthTenant\Http\Controllers\Web\AuthController;
use App\Modules\AuthTenant\Http\Controllers\Web\BranchController;
use App\Modules\AuthTenant\Http\Controllers\Web\DashboardController;
use App\Modules\AuthTenant\Http\Controllers\Web\ShopSettingsController;
use App\Modules\AuthTenant\Http\Controllers\Web\StaffController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::middleware(['auth', 'tenant'])->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::prefix('settings')->name('tenant.')->group(function (): void {
        Route::get('/shop', [ShopSettingsController::class, 'edit'])->name('shop.edit');
        Route::put('/shop', [ShopSettingsController::class, 'update'])->name('shop.update');
    });

    Route::prefix('branches')->name('tenant.branches.')->group(function (): void {
        Route::get('/', [BranchController::class, 'index'])->name('index');
        Route::post('/', [BranchController::class, 'store'])->name('store');
        Route::patch('/{branch}/switch', [BranchController::class, 'switch'])->name('switch');
    });

    Route::prefix('staff')->name('tenant.staff.')->group(function (): void {
        Route::get('/', [StaffController::class, 'index'])->name('index');
        Route::post('/', [StaffController::class, 'store'])->name('store');
        Route::patch('/{membership}/status', [StaffController::class, 'toggleStatus'])->name('toggle-status');
    });
});
