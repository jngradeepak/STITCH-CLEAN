<?php

namespace App\Modules\Measurements\Services;

use App\Modules\Customers\Models\Customer;
use App\Modules\Measurements\Models\CustomerMeasurement;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\UploadedFile;

/**
 * Shared service for creating/updating customer measurement profiles and photos.
 */
class CustomerMeasurementService
{
    public function __construct(
        private readonly MeasurementPhotoService $photoService,
        private readonly TenantContext $tenantContext,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $photos
     */
    public function saveForCustomer(Customer $customer, array $data, array $photos = []): CustomerMeasurement
    {
        $companyId = (int) $this->tenantContext->companyId();
        $cleanValues = $this->normalizeMeasurements($data['measurements'] ?? []);
        $storedPhotos = $photos !== [] ? $this->photoService->storeMany($companyId, $photos) : [];

        return CustomerMeasurement::query()->create([
            'customer_id' => $customer->id,
            'template_id' => $data['template_id'] ?? null,
            'profile_label' => trim((string) ($data['profile_label'] ?? 'Self')) ?: 'Self',
            'measurements_json' => $cleanValues,
            'unit' => $data['unit'] ?? 'in',
            'notes' => $data['notes'] ?? null,
            'reference_photos_json' => $storedPhotos,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $photos
     */
    public function updateMeasurement(CustomerMeasurement $measurement, array $data, array $photos = []): CustomerMeasurement
    {
        $companyId = (int) $this->tenantContext->companyId();
        $existingPhotos = $measurement->reference_photos_json ?? [];
        $newPhotos = $photos !== [] ? $this->photoService->storeMany($companyId, $photos) : [];

        $measurement->update([
            'template_id' => $data['template_id'] ?? $measurement->template_id,
            'profile_label' => trim((string) ($data['profile_label'] ?? $measurement->profile_label)) ?: 'Self',
            'measurements_json' => $this->normalizeMeasurements($data['measurements'] ?? []),
            'unit' => $data['unit'] ?? $measurement->unit,
            'notes' => $data['notes'] ?? null,
            'reference_photos_json' => array_values(array_merge($existingPhotos, $newPhotos)),
        ]);

        return $measurement->fresh('template');
    }

    public function deleteMeasurement(CustomerMeasurement $measurement): void
    {
        $this->photoService->deleteMany($measurement->reference_photos_json ?? []);
        $measurement->delete();
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, string>
     */
    private function normalizeMeasurements(array $raw): array
    {
        $clean = [];

        foreach ($raw as $label => $value) {
            $trimmedLabel = trim((string) $label);
            $trimmedValue = trim((string) $value);

            if ($trimmedLabel !== '' && $trimmedValue !== '') {
                $clean[$trimmedLabel] = $trimmedValue;
            }
        }

        return $clean;
    }
}
