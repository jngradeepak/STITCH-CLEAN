<?php

namespace App\Modules\Measurements\Services;

use App\Modules\Measurements\Models\MeasurementTemplate;

/**
 * Seeds practical tailoring measurement templates for a newly onboarded shop.
 */
class DefaultTemplateSeederService
{
    /**
     * @return array<int, array{garment_name: string, category: string, unit: string, fields_json: array<int, string>}>
     */
    public static function defaults(): array
    {
        return [
            [
                'garment_name' => 'Shirt',
                'category' => 'gents',
                'unit' => 'in',
                'fields_json' => ['Length', 'Chest', 'Waist', 'Shoulder', 'Sleeve', 'Neck / Collar', 'Cuff'],
            ],
            [
                'garment_name' => 'Pant / Trouser',
                'category' => 'gents',
                'unit' => 'in',
                'fields_json' => ['Length', 'Waist', 'Hip / Seat', 'Thigh', 'Knee', 'Mohri / Bottom', 'Fork / Rise'],
            ],
            [
                'garment_name' => 'Kurta',
                'category' => 'ethnic',
                'unit' => 'in',
                'fields_json' => ['Length', 'Chest', 'Waist', 'Shoulder', 'Sleeve', 'Neck', 'Ghera / Slit'],
            ],
            [
                'garment_name' => 'Coat / Blazer',
                'category' => 'gents',
                'unit' => 'in',
                'fields_json' => ['Length', 'Chest', 'Stomach', 'Hip', 'Shoulder', 'Sleeve', 'Cross Back'],
            ],
            [
                'garment_name' => 'Ladies Suit / Kurti',
                'category' => 'ladies',
                'unit' => 'in',
                'fields_json' => ['Length', 'Upper Chest', 'Bust', 'Waist', 'Hip', 'Shoulder', 'Sleeve', 'Front Neck', 'Back Neck'],
            ],
            [
                'garment_name' => 'Blouse',
                'category' => 'ladies',
                'unit' => 'in',
                'fields_json' => ['Length', 'Chest', 'Waist', 'Shoulder', 'Sleeve', 'Armhole', 'Front Neck', 'Back Neck', 'Apex Point'],
            ],
        ];
    }

    public function seedForCompany(int $companyId): void
    {
        foreach (self::defaults() as $template) {
            MeasurementTemplate::withoutGlobalScopes()->firstOrCreate(
                [
                    'company_id' => $companyId,
                    'garment_name' => $template['garment_name'],
                ],
                [
                    'category' => $template['category'],
                    'fields_json' => $template['fields_json'],
                    'unit' => $template['unit'],
                    'is_active' => true,
                ]
            );
        }
    }
}
