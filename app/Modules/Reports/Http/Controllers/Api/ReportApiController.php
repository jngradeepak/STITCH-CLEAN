<?php

namespace App\Modules\Reports\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\AuthTenant\Models\Company;
use App\Modules\Reports\Services\ReportService;
use App\Modules\WorkshopKarigar\Services\WorkshopService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportApiController extends Controller
{
    public function summary(
        Request $request,
        TenantContext $tenantContext,
        ReportService $reportService,
        WorkshopService $workshopService
    ): JsonResponse {
        abort_unless($request->user()?->can('reports.view'), 403);

        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'branch_id' => ['nullable', 'integer', 'min:0'],
        ]);

        $company = Company::query()->findOrFail($tenantContext->companyId());
        $today = now($company->timezone ?: config('app.timezone'))->toDateString();
        $fromDate = (string) ($validated['from'] ?? $today);
        $toDate = (string) ($validated['to'] ?? $today);
        $branchId = isset($validated['branch_id']) && (int) $validated['branch_id'] > 0 ? (int) $validated['branch_id'] : null;

        return response()->json([
            'from' => $fromDate,
            'to' => $toDate,
            'collection' => $reportService->dailyCollection($fromDate, $toDate, $branchId, $company->timezone),
            'delivery_schedule' => $reportService->deliverySchedule(null, $branchId, $company->timezone),
            'service_revenue' => $reportService->serviceWiseRevenue($fromDate, $toDate, $branchId),
            'karigar_ledger' => $workshopService->karigarLedgerSummary(),
        ]);
    }
}
