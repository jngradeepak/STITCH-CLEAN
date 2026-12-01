<?php

namespace App\Modules\Reports\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Reports\Services\ReportService;
use App\Modules\WorkshopKarigar\Services\WorkshopService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportApiController extends Controller
{
    public function summary(Request $request, ReportService $reportService, WorkshopService $workshopService): JsonResponse
    {
        abort_unless($request->user()?->can('reports.view'), 403);

        $fromDate = $request->string('from', now()->toDateString())->toString();
        $toDate = $request->string('to', now()->toDateString())->toString();

        return response()->json([
            'from' => $fromDate,
            'to' => $toDate,
            'collection' => $reportService->dailyCollection($fromDate, $toDate),
            'delivery_schedule' => $reportService->deliverySchedule(),
            'service_revenue' => $reportService->serviceWiseRevenue($fromDate, $toDate),
            'karigar_ledger' => $workshopService->karigarLedgerSummary(),
        ]);
    }
}
