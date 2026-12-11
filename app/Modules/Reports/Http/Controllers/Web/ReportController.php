<?php

namespace App\Modules\Reports\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\AuthTenant\Models\Branch;
use App\Modules\AuthTenant\Models\Company;
use App\Modules\Reports\Exports\DailySalesExport;
use App\Modules\Reports\Exports\KarigarLedgerExport;
use App\Modules\Reports\Services\ReportService;
use App\Modules\WorkshopKarigar\Services\WorkshopService;
use App\Support\Pagination\PaginatorHelper;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function index(
        Request $request,
        TenantContext $tenantContext,
        ReportService $reportService,
        WorkshopService $workshopService
    ): View {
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
        $branchId = (int) ($validated['branch_id'] ?? 0);
        $resolvedBranch = $branchId > 0 ? $branchId : null;
        $perPage = PaginatorHelper::resolvePerPage($request);

        return view('reports.index', [
            'company' => $company,
            'branches' => Branch::query()->where('status', 'active')->orderByDesc('is_default')->orderBy('name')->get(),
            'branchId' => $branchId,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'perPage' => $perPage,
            'collection' => $reportService->dailyCollection($fromDate, $toDate, $resolvedBranch, $company->timezone),
            'schedule' => $reportService->deliverySchedule(null, $resolvedBranch, $company->timezone),
            'serviceRevenue' => $reportService->serviceWiseRevenue($fromDate, $toDate, $resolvedBranch),
            'karigarLedger' => PaginatorHelper::paginateCollection($workshopService->karigarLedgerSummary(), $perPage, $request),
        ]);
    }

    public function exportSales(Request $request, TenantContext $tenantContext, ReportService $reportService): BinaryFileResponse
    {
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
        $branchId = (int) ($validated['branch_id'] ?? 0);
        $resolvedBranch = $branchId > 0 ? $branchId : null;
        $collection = $reportService->dailyCollection($fromDate, $toDate, $resolvedBranch, $company->timezone);

        return Excel::download(
            new DailySalesExport($collection['payments']),
            "sales-collection-{$fromDate}-to-{$toDate}.xlsx"
        );
    }

    public function exportKarigars(Request $request, WorkshopService $workshopService): BinaryFileResponse
    {
        abort_unless($request->user()?->can('reports.view'), 403);

        return Excel::download(
            new KarigarLedgerExport($workshopService->karigarLedgerSummary()),
            'karigar-wage-ledger.xlsx'
        );
    }
}
