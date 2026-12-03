<?php

use App\Modules\AuthTenant\Models\Company;
use App\Modules\WorkshopKarigar\Services\WorkshopService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('wages:credit-monthly {month?}', function (?string $month = null): void {
    $salaryMonth = $month ?: now()->format('Y-m');
    $tenantContext = app(TenantContext::class);
    $workshopService = app(WorkshopService::class);
    $totalCredited = 0;

    Company::query()->where('status', 'active')->each(function (Company $company) use ($tenantContext, $workshopService, $salaryMonth, &$totalCredited): void {
        $tenantContext->setCompanyId($company->id);
        $totalCredited += $workshopService->creditMonthlySalary($salaryMonth)->count();
    });

    $this->info("Credited {$salaryMonth} salary for {$totalCredited} staff member(s).");
})->purpose('Credit monthly salaries for all active monthly staff across shops');

Schedule::command('wages:credit-monthly')->monthlyOn(1, '00:05');
