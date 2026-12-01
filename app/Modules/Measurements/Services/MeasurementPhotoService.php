<?php

namespace App\Modules\Measurements\Services;

use App\Support\Media\CompressedImageService;
use Illuminate\Http\UploadedFile;

/**
 * Compresses and stores design reference photos per tenant.
 */
class MeasurementPhotoService
{
    public function __construct(
        private readonly CompressedImageService $imageService,
    ) {}

    /**
     * @param  array<int, UploadedFile>  $files
     * @return array<int, string>
     */
    public function storeMany(int $companyId, array $files): array
    {
        return $this->imageService->storeMany($companyId, 'measurements', $files);
    }

    /**
     * @param  array<int, string>  $paths
     */
    public function deleteMany(array $paths): void
    {
        $this->imageService->deleteMany($paths);
    }
}
