<?php

namespace App\Modules\PaymentsBilling\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\AuthTenant\Models\Company;
use App\Modules\GarmentTags\Services\TagCodeGeneratorService;
use App\Modules\OrdersPOS\Models\Order;
use App\Modules\PaymentsBilling\Services\ReceiptPdfService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ReceiptController extends Controller
{
    public function thermal(
        Request $request,
        Order $order,
        TenantContext $tenantContext,
        TagCodeGeneratorService $tagGenerator
    ): View {
        abort_unless($request->user()?->can('orders.view'), 403);

        $order->load(['customer', 'branch', 'items', 'payments']);
        $company = Company::query()->findOrFail($tenantContext->companyId());
        $width = $request->string('width')->toString() === '58mm' ? '58mm' : '80mm';

        return view('receipts.thermal', [
            'order' => $order,
            'company' => $company,
            'width' => $width,
            'barcodeSvg' => $tagGenerator->barcodeSvg($order->order_number, 1.5, 34),
            'qrSvg' => $tagGenerator->qrSvg(route('tags.scan', ['code' => $order->order_number]), 76),
        ]);
    }

    public function pdf(
        Request $request,
        Order $order,
        TenantContext $tenantContext,
        ReceiptPdfService $receiptPdf
    ): Response {
        abort_unless($request->user()?->can('orders.view'), 403);

        $company = Company::query()->findOrFail($tenantContext->companyId());
        $format = $request->string('format', 'a4')->toString();
        $pdf = $receiptPdf->makePdf($order, $company, $format);

        $filename = sprintf('%s-%s.pdf', $order->order_number, $format);

        return $request->boolean('download')
            ? $pdf->download($filename)
            : $pdf->stream($filename);
    }
}
