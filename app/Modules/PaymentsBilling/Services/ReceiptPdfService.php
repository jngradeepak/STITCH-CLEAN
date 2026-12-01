<?php

namespace App\Modules\PaymentsBilling\Services;

use App\Modules\AuthTenant\Models\Company;
use App\Modules\GarmentTags\Services\TagCodeGeneratorService;
use App\Modules\OrdersPOS\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfWrapper;

/**
 * Renders 58mm/80mm thermal receipts and A4/A5 invoice PDFs for orders.
 */
class ReceiptPdfService
{
    public function __construct(
        private readonly TagCodeGeneratorService $tagGenerator,
    ) {}

    public function makePdf(Order $order, Company $company, string $format = 'a4'): DomPdfWrapper
    {
        $order->loadMissing(['customer', 'branch', 'items', 'payments']);

        $format = in_array($format, ['58mm', '80mm', 'a5', 'a4'], true) ? $format : 'a4';
        $scanUrl = route('tags.scan', ['code' => $order->order_number]);

        $pdf = Pdf::loadView('receipts.invoice-pdf', [
            'order' => $order,
            'company' => $company,
            'format' => $format,
            'barcodeUri' => $this->tagGenerator->barcodePngDataUri($order->order_number, 2, 34),
            'qrUri' => $this->tagGenerator->qrSvgDataUri($scanUrl, 72),
        ]);

        if ($format === '58mm') {
            $pdf->setPaper([0, 0, 164.41, 620.0]);
        } elseif ($format === '80mm') {
            $pdf->setPaper([0, 0, 226.77, 720.0]);
        } elseif ($format === 'a5') {
            $pdf->setPaper('a5', 'portrait');
        } else {
            $pdf->setPaper('a4', 'portrait');
        }

        return $pdf;
    }
}
