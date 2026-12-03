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

        $fromDate = $request->string('from', now()->toDateString())->toString();
        $toDate = $request->string('to', now()->toDateString())->toString();
        $branchId = $request->integer('branch_id');
        $resolvedBranch = $branchId > 0 ? $branchId : null;
        $perPage = PaginatorHelper::resolvePerPage($request);

        return view('reports.index', [
            'company' => Company::query()->findOrFail($tenantContext->companyId()),
            'branches' => Branch::query()->where('status', 'active')->orderByDesc('is_default')->orderBy('name')->get(),
            'branchId' => $branchId,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'perPage' => $perPage,
            'collection' => $reportService->dailyCollection($fromDate, $toDate, $resolvedBranch),
            'schedule' => $reportService->deliverySchedule(null, $resolvedBranch),
            'serviceRevenue' => $reportService->serviceWiseRevenue($fromDate, $toDate, $resolvedBranch),
            'karigarLedger' => PaginatorHelper::paginateCollection($workshopService->karigarLedgerSummary(), $perPage, $request),
        ]);
    }

    public function exportSales(Request $request, ReportService $reportService): BinaryFileResponse
    {
        abort_unless($request->user()?->can('reports.view'), 403);

        $fromDate = $request->string('from', now()->toDateString())->toString();
        $toDate = $request->string('to', now()->toDateString())->toString();
        $branchId = $request->integer('branch_id');
        $resolvedBranch = $branchId > 0 ? $branchId : null;
        $collection = $reportService->dailyCollection($fromDate, $toDate, $resolvedBranch);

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
