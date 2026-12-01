<?php

namespace App\Modules\GarmentTags\Services;

use Picqer\Barcode\BarcodeGenerator;
use Picqer\Barcode\BarcodeGeneratorPNG;
use Picqer\Barcode\BarcodeGeneratorSVG;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

/**
 * Generates Code-128 barcodes and QR codes for garment tags and thermal receipts.
 */
class TagCodeGeneratorService
{
    public function barcodeSvg(string $code, float $widthFactor = 1.6, float $height = 36): string
    {
        $generator = new BarcodeGeneratorSVG();

        return $generator->getBarcode($code, BarcodeGenerator::TYPE_CODE_128, $widthFactor, $height);
    }

    public function barcodePngDataUri(string $code, int $widthFactor = 2, int $height = 40): string
    {
        $generator = new BarcodeGeneratorPNG();
        $generator->useGd();

        $png = $generator->getBarcode($code, BarcodeGenerator::TYPE_CODE_128, $widthFactor, $height);

        return 'data:image/png;base64,'.base64_encode($png);
    }

    public function qrSvg(string $payload, int $size = 84): string
    {
        return (string) QrCode::format('svg')->size($size)->margin(1)->generate($payload);
    }

    public function qrSvgDataUri(string $payload, int $size = 84): string
    {
        $svg = $this->qrSvg($payload, $size);

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
