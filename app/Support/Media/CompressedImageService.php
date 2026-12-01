<?php

namespace App\Support\Media;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Format;
use Intervention\Image\ImageManager;

/**
 * Shared image compression and tenant-scoped storage helper.
 */
class CompressedImageService
{
    /**
     * @param  array<int, UploadedFile>  $files
     * @return array<int, string>
     */
    public function storeMany(int $companyId, string $folder, array $files, int $maxWidth = 1200, int $quality = 80): array
    {
        $paths = [];
        $manager = ImageManager::usingDriver(Driver::class);
        $cleanFolder = trim($folder, '/');

        foreach ($files as $file) {
            if (! $file instanceof UploadedFile || ! $file->isValid()) {
                continue;
            }

            $encoded = $manager->decode($file->get())
                ->orient()
                ->scaleDown(width: $maxWidth)
                ->encodeUsingFormat(Format::JPEG, quality: $quality)
                ->toString();

            $relativePath = sprintf(
                'tenants/%d/%s/%s.jpg',
                $companyId,
                $cleanFolder,
                Str::uuid()->toString()
            );

            Storage::disk('public')->put($relativePath, $encoded);
            $paths[] = $relativePath;
        }

        return $paths;
    }

    /**
     * @param  array<int, string>  $paths
     */
    public function deleteMany(array $paths): void
    {
        foreach ($paths as $path) {
            if ($path !== '') {
                Storage::disk('public')->delete($path);
            }
        }
    }
}
