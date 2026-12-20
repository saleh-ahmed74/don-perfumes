<?php

namespace Database\Seeders;

use App\Models\DeliveryArea;
use App\Models\StoreSetting;
use Illuminate\Database\Seeder;

class DemoStoreConfigurationSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['Cairo', 'القاهرة', 'Cairo', 35],
            ['Giza', 'الجيزة', 'Giza', 40],
            ['Alexandria', 'الإسكندرية', 'Alexandria', 55],
            ['Other governorates', 'باقي المحافظات', 'Other governorates', 65],
        ] as $sortOrder => [$key, $nameAr, $nameEn, $fee]) {
            DeliveryArea::firstOrCreate(['name_en' => $key], [
                'name_ar' => $nameAr,
                'name_en' => $nameEn,
                'fee' => number_format($fee, 2, '.', ''),
                'is_active' => true,
                'is_default' => false,
                'sort_order' => $sortOrder,
            ]);
        }

        if (! DeliveryArea::query()->where('is_default', true)->exists()) {
            DeliveryArea::query()->where('name_en', 'Cairo')->update(['is_default' => true]);
        }

        foreach ([
            ['identity', 'brand_name', 'Don Perfumes', true],
            ['identity', 'currency', 'ج.م', true],
            ['identity', 'currency_code', 'EGP', true],
            ['payments', 'cod_enabled', '1', true],
            ['payments', 'instapay_enabled', '0', true],
            ['payments', 'vodafone_enabled', '0', true],
            ['payments', 'proof_required', '1', true],
            ['homepage', 'homepage_title_ar', 'عطور فاخرة وأصلية', true],
            ['homepage', 'homepage_title_en', 'Fine and Original Fragrances', true],
            ['homepage', 'homepage_subtitle_ar', 'جودة عالية بأسعار مناسبة', true],
            ['homepage', 'homepage_subtitle_en', 'Quality fragrances at great prices', true],
        ] as [$group, $key, $value, $public]) {
            StoreSetting::firstOrCreate(
                ['group' => $group, 'key' => $key],
                ['value' => $value, 'public' => $public],
            );
        }
    }
}
