<?php

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Models\Service;
use App\Modules\Catalog\Models\ServiceCategory;

/**
 * Seeds practical tailoring, boutique, and dry-cleaning services for a shop.
 */
class DefaultCatalogSeederService
{
    /**
     * @return array<int, array{
     *     name: string,
     *     service_type: string,
     *     sort_order: int,
     *     services: array<int, array{name: string, base_price: float, urgent_price: float, default_karigar_wage: float, turnaround_days: int}>
     * }>
     */
    public static function defaults(): array
    {
        return [
            [
                'name' => 'Gents Tailoring',
                'service_type' => 'tailoring',
                'sort_order' => 1,
                'services' => [
                    ['name' => 'Shirt Stitching', 'base_price' => 350, 'urgent_price' => 500, 'default_karigar_wage' => 180, 'turnaround_days' => 4],
                    ['name' => 'Pant / Trouser Stitching', 'base_price' => 450, 'urgent_price' => 650, 'default_karigar_wage' => 240, 'turnaround_days' => 4],
                    ['name' => 'Kurta Pyjama', 'base_price' => 600, 'urgent_price' => 850, 'default_karigar_wage' => 320, 'turnaround_days' => 5],
                    ['name' => '3-Piece Suit', 'base_price' => 3500, 'urgent_price' => 4500, 'default_karigar_wage' => 1600, 'turnaround_days' => 7],
                ],
            ],
            [
                'name' => 'Ladies Boutique',
                'service_type' => 'tailoring',
                'sort_order' => 2,
                'services' => [
                    ['name' => 'Ladies Suit / Kurti', 'base_price' => 550, 'urgent_price' => 800, 'default_karigar_wage' => 280, 'turnaround_days' => 4],
                    ['name' => 'Designer Blouse', 'base_price' => 450, 'urgent_price' => 650, 'default_karigar_wage' => 220, 'turnaround_days' => 3],
                ],
            ],
            [
                'name' => 'Dry Cleaning & Press',
                'service_type' => 'dry_clean',
                'sort_order' => 3,
                'services' => [
                    ['name' => 'Coat / Blazer Dry Clean', 'base_price' => 250, 'urgent_price' => 350, 'default_karigar_wage' => 60, 'turnaround_days' => 3],
                    ['name' => 'Saree Dry Clean & Polish', 'base_price' => 220, 'urgent_price' => 320, 'default_karigar_wage' => 50, 'turnaround_days' => 3],
                    ['name' => 'Blanket / Quilt Dry Clean', 'base_price' => 350, 'urgent_price' => 500, 'default_karigar_wage' => 80, 'turnaround_days' => 4],
                    ['name' => 'Steam Press (Per Piece)', 'base_price' => 30, 'urgent_price' => 50, 'default_karigar_wage' => 10, 'turnaround_days' => 1],
                ],
            ],
            [
                'name' => 'Alteration & Rafu',
                'service_type' => 'alteration',
                'sort_order' => 4,
                'services' => [
                    ['name' => 'Pant Length / Waist Alteration', 'base_price' => 100, 'urgent_price' => 150, 'default_karigar_wage' => 50, 'turnaround_days' => 1],
                    ['name' => 'Darning / Rafu', 'base_price' => 150, 'urgent_price' => 220, 'default_karigar_wage' => 75, 'turnaround_days' => 2],
                ],
            ],
        ];
    }

    public function seedForCompany(int $companyId): void
    {
        foreach (self::defaults() as $categoryData) {
            $category = ServiceCategory::withoutGlobalScopes()->firstOrCreate(
                [
                    'company_id' => $companyId,
                    'name' => $categoryData['name'],
                ],
                [
                    'service_type' => $categoryData['service_type'],
                    'sort_order' => $categoryData['sort_order'],
                    'is_active' => true,
                ]
            );

            foreach ($categoryData['services'] as $serviceData) {
                Service::withoutGlobalScopes()->firstOrCreate(
                    [
                        'company_id' => $companyId,
                        'category_id' => $category->id,
                        'name' => $serviceData['name'],
                    ],
                    [
                        'base_price' => $serviceData['base_price'],
                        'urgent_price' => $serviceData['urgent_price'],
                        'default_karigar_wage' => $serviceData['default_karigar_wage'],
                        'turnaround_days' => $serviceData['turnaround_days'],
                        'status' => 'active',
                    ]
                );
            }
        }
    }
}
