<?php

use App\Modules\AuthTenant\Http\Controllers\Web\AuthController;
use App\Modules\AuthTenant\Http\Controllers\Web\BranchController;
use App\Modules\AuthTenant\Http\Controllers\Web\DashboardController;
use App\Modules\AuthTenant\Http\Controllers\Web\PasswordResetController;
use App\Modules\AuthTenant\Http\Controllers\Web\ProfileController;
use App\Modules\AuthTenant\Http\Controllers\Web\ShopSettingsController;
use App\Modules\AuthTenant\Http\Controllers\Web\StaffController;
use App\Modules\AuthTenant\Http\Controllers\Web\SuperAdminController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:10,1')
        ->name('login.attempt');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle:5,1')
        ->name('register.store');

    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])
        ->middleware('throttle:5,1')
        ->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'resetPassword'])
        ->middleware('throttle:5,1')
        ->name('password.update');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

Route::middleware(['auth', 'super_admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/dashboard', [SuperAdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/tenants', [SuperAdminController::class, 'tenants'])->name('tenants.index');
    Route::patch('/tenants/{company}/status', [SuperAdminController::class, 'toggleTenantStatus'])->name('tenants.toggle-status');
    Route::post('/tenants/{company}/assign-plan', [SuperAdminController::class, 'assignTenantPlan'])->name('tenants.assign-plan');
    Route::get('/plans', [SuperAdminController::class, 'plans'])->name('plans.index');
    Route::post('/plans', [SuperAdminController::class, 'storePlan'])->name('plans.store');
    Route::patch('/plans/{plan}', [SuperAdminController::class, 'updatePlan'])->name('plans.update');
    Route::patch('/plans/{plan}/toggle', [SuperAdminController::class, 'togglePlan'])->name('plans.toggle');
    Route::get('/payments', [SuperAdminController::class, 'payments'])->name('payments.index');
    Route::get('/settings', [SuperAdminController::class, 'settings'])->name('settings.edit');
    Route::put('/settings', [SuperAdminController::class, 'updateSettings'])->name('settings.update');
    Route::get('/website-settings', [SuperAdminController::class, 'websiteSettings'])->name('website-settings.edit');
    Route::put('/website-settings', [SuperAdminController::class, 'updateWebsiteSettings'])->name('website-settings.update');
    Route::get('/smtp-settings', [SuperAdminController::class, 'smtpSettings'])->name('smtp-settings.edit');
    Route::put('/smtp-settings', [SuperAdminController::class, 'updateSmtpSettings'])->name('smtp-settings.update');
    Route::post('/smtp-settings/test', [SuperAdminController::class, 'sendTestEmail'])->name('smtp-settings.test');
});

Route::middleware(['auth', 'tenant'])->group(function (): void {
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
        Route::put('/{membership}', [StaffController::class, 'update'])->name('update');
        Route::patch('/{membership}/status', [StaffController::class, 'toggleStatus'])->name('toggle-status');
    });
});
