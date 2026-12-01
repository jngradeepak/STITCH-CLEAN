<?php

namespace App\Modules\Reports\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\AuthTenant\Models\Company;
use App\Modules\Reports\Exports\DailySalesExport;
use App\Modules\Reports\Exports\KarigarLedgerExport;
use App\Modules\Reports\Services\ReportService;
use App\Modules\WorkshopKarigar\Services\WorkshopService;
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

        return view('reports.index', [
            'company' => Company::query()->findOrFail($tenantContext->companyId()),
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'collection' => $reportService->dailyCollection($fromDate, $toDate),
            'schedule' => $reportService->deliverySchedule(),
            'serviceRevenue' => $reportService->serviceWiseRevenue($fromDate, $toDate),
            'karigarLedger' => $workshopService->karigarLedgerSummary(),
        ]);
    }

    public function exportSales(Request $request, ReportService $reportService): BinaryFileResponse
    {
        abort_unless($request->user()?->can('reports.view'), 403);

        $fromDate = $request->string('from', now()->toDateString())->toString();
        $toDate = $request->string('to', now()->toDateString())->toString();
        $collection = $reportService->dailyCollection($fromDate, $toDate);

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
