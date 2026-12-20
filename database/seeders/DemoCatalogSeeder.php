<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Offer;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DemoCatalogSeeder extends Seeder
{
    /**
     * Add repeatable sample products for local development and storefront demos.
     */
    public function run(): void
    {
        $hiddenCategorySlugs = ['testers', 'assaf', 'qurashi', 'air-fresheners', 'incense', 'sprays'];
        $categories = [
            ['for-him', 'عطور رجالية', 'For Him'],
            ['for-her', 'عطور نسائية', 'For Her'],
            ['unisex', 'عطور للجنسين', 'Unisex'],
            ['offers', 'عروض وخصومات', 'Offers'],
            ['testers', 'تيسترات', 'Testers'],
            ['assaf', 'عطور عساف', 'Assaf Perfumes'],
            ['qurashi', 'عطور القرشي', 'Al Qurashi Perfumes'],
            ['air-fresheners', 'معطرات جو', 'Air Fresheners'],
            ['incense', 'بخور', 'Incense'],
            ['sprays', 'سبراي', 'Body Sprays'],
        ];

        $products = [
            'for-him' => [
                ['عود ملكي', 'Royal Oud', 'دافئ وفاخر بنفحات العود والأخشاب', 'A warm, refined blend of oud and woods', 180],
                ['ليذر نايت', 'Leather Night', 'جلدي أنيق بلمسات من التوابل والعنبر', 'Elegant leather with spice and amber', 165],
                ['أزور بلو', 'Azure Blue', 'انتعاش بحري مع الحمضيات والأخشاب', 'Fresh marine notes with citrus and woods', 150],
                ['مسك سلطان', 'Sultan Musk', 'مسك رجالي ناعم بقاعدة خشبية', 'Smooth masculine musk with woody depth', 135],
            ],
            'for-her' => [
                ['روز بلوم', 'Rose Bloom', 'باقة زهرية من الورد والفاوانيا', 'A floral bouquet of rose and peony', 155],
                ['فانيلا دريم', 'Vanilla Dream', 'فانيلا كريمية مع لمسة من الكراميل', 'Creamy vanilla with a soft caramel note', 145],
                ['جاسمين بيرل', 'Jasmine Pearl', 'ياسمين أبيض منعش ولمسات بودرية', 'Fresh white jasmine with powdery notes', 160],
                ['سارا بلَش', 'Sara Blush', 'عطر ناعم من الفواكه والزهور البيضاء', 'A gentle blend of fruit and white florals', 140],
            ],
            'unisex' => [
                ['عنبر وود', 'Amber Wood', 'عنبر دافئ وأخشاب عطرية متوازنة', 'Balanced warm amber and aromatic woods', 170],
                ['كلين مسك', 'Clean Musk', 'مسك نظيف وخفيف للاستخدام اليومي', 'Clean, light musk for everyday wear', 125],
                ['سيتروس تريل', 'Citrus Trail', 'حمضيات مشرقة مع أعشاب عطرية', 'Bright citrus with aromatic herbs', 130],
                ['سافران بلوم', 'Saffron Bloom', 'زعفران ناعم يلتقي بالورد والعنبر', 'Soft saffron paired with rose and amber', 175],
            ],
            'offers' => [
                ['دون وايت', 'Don White', 'زيت عطري فرنسي برائحة نظيفة وأنيقة', 'A clean and elegant French fragrance oil', 140],
                ['دون بينك', 'Don Pink', 'رائحة زهرية هادئة بلمسات فاكهية', 'A soft floral scent with fruity accents', 150],
                ['ليالي المروه', 'Marwah Nights', 'مزيج شرقي غني من العود والعنبر', 'A rich oriental blend of oud and amber', 185],
                ['ديالا', 'Diala', 'عطر زهري ناعم بلمسة بودرية', 'A soft floral fragrance with a powdery finish', 95],
            ],
            'testers' => [
                ['تستر سيجنتشر', 'Signature Tester', 'نسخة اختبارية لتجربة الرائحة قبل الشراء', 'A tester size to explore the scent before buying', 85],
                ['تستر أمبر', 'Amber Tester', 'تركيبة عنبرية مركزة بحجم عملي', 'A practical tester with a concentrated amber blend', 90],
                ['تستر روز', 'Rose Tester', 'نفحات ورد واضحة في عبوة تجريبية', 'Clear rose notes in a compact tester bottle', 85],
                ['تستر عود', 'Oud Tester', 'عود شرقي مركز للتجربة اليومية', 'Concentrated oriental oud for daily sampling', 95],
            ],
            'assaf' => [
                ['عساف ليذر', 'Assaf Leather', 'مزيج جلدي شرقي بلمسات من البهارات', 'An oriental leather blend with spice', 175],
                ['عساف روز', 'Assaf Rose', 'ورد مخملي مع نفحات ناعمة من المسك', 'Velvety rose with soft musk notes', 165],
                ['عساف عود', 'Assaf Oud', 'عود غني بتوازن بين الدفء والحلاوة', 'Rich oud balanced between warmth and sweetness', 195],
                ['عساف سيلفر', 'Assaf Silver', 'انتعاش حمضي وأخشاب خفيفة', 'Bright citrus and light woods', 155],
            ],
            'qurashi' => [
                ['القرشي مسك', 'Al Qurashi Musk', 'مسك أبيض بطابع هادئ ونظيف', 'Quiet, clean white musk', 145],
                ['القرشي عود', 'Al Qurashi Oud', 'نفحات عود وبهارات شرقية', 'Oud and oriental spice notes', 190],
                ['القرشي ورد', 'Al Qurashi Rose', 'ورد طائفي بلمسة عصرية', 'Taif rose with a modern touch', 175],
                ['القرشي عنبر', 'Al Qurashi Amber', 'عنبر دافئ مع فانيلا ناعمة', 'Warm amber with smooth vanilla', 165],
            ],
            'air-fresheners' => [
                ['نسيم القطن', 'Cotton Breeze', 'معطر جو برائحة قطن منعشة للمنزل', 'A fresh cotton-scented home air freshener', 110],
                ['حديقة الورد', 'Rose Garden', 'ورد وزهور بيضاء لأجواء هادئة', 'Rose and white florals for a calm room', 115],
                ['عود المنزل', 'Home Oud', 'نفحات عود دافئة للمجالس', 'Warm oud notes for living spaces', 125],
                ['حمضيات الصباح', 'Morning Citrus', 'حمضيات مشرقة لإنعاش أجواء المكان', 'Bright citrus to refresh your space', 105],
            ],
            'incense' => [
                ['بخور الملوك', 'Royal Bakhoor', 'بخور شرقي غني بالعود والعنبر', 'Oriental bakhoor rich with oud and amber', 220],
                ['بخور الورد', 'Rose Bakhoor', 'مزيج بخور ناعم مع نفحات الورد', 'A gentle incense blend with rose notes', 195],
                ['بخور العود', 'Oud Bakhoor', 'عود معطر للمناسبات والضيافة', 'Scented oud for gatherings and hospitality', 240],
                ['بخور المسك', 'Musk Bakhoor', 'مسك دافئ في تركيبة بخورية هادئة', 'Warm musk in a mellow incense blend', 185],
            ],
            'sprays' => [
                ['سبراي فريش', 'Fresh Spray', 'سبراي خفيف برائحة حمضية منعشة', 'A light spray with refreshing citrus notes', 120],
                ['سبراي روز', 'Rose Spray', 'رذاذ زهري ناعم للاستخدام اليومي', 'A soft floral mist for everyday use', 125],
                ['سبراي فانيلا', 'Vanilla Spray', 'فانيلا دافئة برائحة مريحة', 'Comforting warm vanilla', 130],
                ['سبراي مسك', 'Musk Spray', 'مسك نظيف في رذاذ عملي', 'Clean musk in a convenient body mist', 115],
            ],
        ];

        $brands = collect([
            ['الرهـاب', 'Al Rehab', 'al-rehab'],
            ['كراون بيرفيومز', 'Crown Perfumes', 'crown-perfumes'],
            ['مروه', 'Marwah', 'marwah'],
            ['دون بيرفيومز', 'Don Perfumes', 'don-perfumes'],
        ])->mapWithKeys(fn (array $brand, int $index): array => [
            $brand[2] => Brand::firstOrCreate(['slug' => $brand[2]], [
                'name_ar' => $brand[0], 'name_en' => $brand[1], 'is_active' => true, 'sort_order' => $index,
            ]),
        ]);

        foreach ($categories as $categoryOrder => [$slug, $nameAr, $nameEn]) {
            $category = Category::updateOrCreate(
                ['slug' => $slug],
                ['name_ar' => $nameAr, 'name_en' => $nameEn, 'is_active' => ! in_array($slug, $hiddenCategorySlugs, true), 'sort_order' => $categoryOrder],
            );

            foreach ($products[$slug] as $productOrder => [$productNameAr, $productNameEn, $descriptionAr, $descriptionEn, $basePrice]) {
                $productSlug = $slug.'-demo-'.Str::slug($productNameEn);
                $brand = $brands->values()[($categoryOrder + $productOrder) % $brands->count()];
                $imagePath = $this->writeDemoImage($productSlug, $productNameEn, $categoryOrder, $productOrder);
                $product = Product::updateOrCreate(['slug' => $productSlug], [
                    'category_id' => $category->id,
                    'brand_id' => $brand->id,
                    'name_ar' => $productNameAr,
                    'name_en' => $productNameEn,
                    'short_description_ar' => $descriptionAr,
                    'short_description_en' => $descriptionEn,
                    'description_ar' => $descriptionAr.'، تم إعداد هذا المنتج كبيانات تجريبية للمتجر.',
                    'description_en' => $descriptionEn.'. This item is sample catalog data for store testing.',
                    'brand' => $brand->name_en,
                    'audience' => in_array($slug, ['for-him', 'assaf', 'qurashi']) ? 'men' : (in_array($slug, ['for-her']) ? 'women' : 'unisex'),
                    'image_path' => $imagePath,
                    'image_alt_ar' => $productNameAr.' — صورة تجريبية',
                    'image_alt_en' => $productNameEn.' — demo image',
                    'status' => in_array($slug, $hiddenCategorySlugs, true) ? 'draft' : 'published',
                    'is_featured' => $productOrder === 0,
                    'sort_order' => $productOrder,
                ]);

                $imageCount = match ($productOrder) {
                    0 => 3,
                    2 => 2,
                    default => 1,
                };

                for ($imageOrder = 0; $imageOrder < $imageCount; $imageOrder++) {
                    $galleryImagePath = $imageOrder === 0
                        ? $imagePath
                        : $this->writeDemoImage($productSlug.'-view-'.$imageOrder, $productNameEn, $categoryOrder, $productOrder, $imageOrder);

                    $product->images()->updateOrCreate(['path' => $galleryImagePath], [
                        'alt_ar' => $productNameAr.' — صورة '.($imageOrder + 1),
                        'alt_en' => $productNameEn.' — image '.($imageOrder + 1),
                        'sort_order' => $imageOrder,
                    ]);
                }

                foreach ([
                    ['6 مل', '6 ml', 6, $basePrice, 1],
                    ['12 مل', '12 ml', 12, (int) round($basePrice * 1.7), 2],
                ] as [$labelAr, $labelEn, $volume, $price, $variantOrder]) {
                    $sku = 'DEMO-'.Str::upper(Str::substr(str_replace('-', '', $slug), 0, 5)).'-'.str_pad((string) ($productOrder + 1), 2, '0', STR_PAD_LEFT).'-'.$volume;
                    $product->variants()->updateOrCreate(['sku' => $sku], [
                        'label_ar' => $labelAr,
                        'label_en' => $labelEn,
                        'volume_ml' => $volume,
                        'format' => in_array($slug, ['air-fresheners', 'sprays']) ? 'spray' : 'oil',
                        'price' => number_format($price, 2, '.', ''),
                        'compare_at_price' => $slug === 'offers' ? number_format($price * 1.2, 2, '.', '') : null,
                        'is_active' => true,
                        'sort_order' => $variantOrder,
                    ]);
                }
            }

            if ($slug === 'offers') {
                Offer::updateOrCreate(['name' => 'Demo catalog — 15% off offers category'], [
                    'type' => 'percentage', 'category_id' => $category->id,
                    'minimum_quantity' => 1, 'value' => '15.00', 'is_active' => true,
                ]);
            }
        }
    }

    private function writeDemoImage(string $slug, string $name, int $categoryOrder, int $productOrder, int $visualVariation = 0): string
    {
        $path = 'demo-catalog/'.$slug.'.svg';
        if (Storage::disk('public')->exists($path)) {
            return $path;
        }

        $palettes = [
            ['#35204f', '#b68b36'], ['#7b3f56', '#f0c8cf'], ['#193c49', '#93c8bd'],
            ['#aa7910', '#f2d87b'], ['#514a42', '#b6a891'], ['#6c3328', '#d2a574'],
            ['#4b392c', '#c3a36a'], ['#375c68', '#d2e4de'], ['#572e20', '#c28d42'],
            ['#71364e', '#e0a9ba'],
        ];
        [$deep, $gold] = $palettes[($categoryOrder + $visualVariation * 3) % count($palettes)];
        $name = htmlspecialchars($name, ENT_QUOTES | ENT_XML1, 'UTF-8');
        $productLabel = $productOrder + 1;
        $viewLabel = $visualVariation + 1;
        $image = <<<SVG
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 800" role="img" aria-label="{$name}">
              <defs>
                <linearGradient id="bg" x1="0" y1="0" x2="1" y2="1"><stop stop-color="{$deep}"/><stop offset="1" stop-color="{$gold}"/></linearGradient>
                <radialGradient id="glow"><stop stop-color="#fff" stop-opacity=".5"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></radialGradient>
                <linearGradient id="glass" x1="0" x2="1"><stop stop-color="#fff" stop-opacity=".2"/><stop offset=".5" stop-color="#fff" stop-opacity=".72"/><stop offset="1" stop-color="#fff" stop-opacity=".15"/></linearGradient>
                <filter id="shadow" x="-.4" y="-.3" width="1.8" height="1.8"><feGaussianBlur stdDeviation="18"/></filter>
              </defs>
              <rect width="800" height="800" fill="url(#bg)"/>
              <circle cx="160" cy="170" r="270" fill="url(#glow)"/>
              <circle cx="690" cy="630" r="230" fill="url(#glow)"/>
              <path d="M0 625 Q200 550 400 630 T800 600 V800 H0Z" fill="#160e16" fill-opacity=".22"/>
              <ellipse cx="408" cy="674" rx="190" ry="42" fill="#130d14" fill-opacity=".32" filter="url(#shadow)"/>
              <rect x="338" y="190" width="124" height="74" rx="10" fill="#d7b45f" stroke="#fff" stroke-opacity=".55" stroke-width="4"/>
              <rect x="365" y="155" width="70" height="48" rx="8" fill="#f3e6c2"/>
              <rect x="255" y="246" width="290" height="404" rx="42" fill="url(#glass)" stroke="#fff" stroke-opacity=".7" stroke-width="6"/>
              <rect x="275" y="428" width="250" height="198" rx="22" fill="{$deep}" fill-opacity=".78"/>
              <circle cx="400" cy="350" r="43" fill="none" stroke="{$gold}" stroke-width="4"/>
              <path d="M400 310 L411 340 442 340 417 359 426 390 400 371 374 390 383 359 358 340 389 340Z" fill="{$gold}"/>
              <text x="400" y="493" text-anchor="middle" fill="#fff" font-family="Georgia,serif" font-size="31" letter-spacing="3">DON</text>
              <text x="400" y="535" text-anchor="middle" fill="#f4dfad" font-family="Arial,sans-serif" font-size="15" letter-spacing="5">PERFUMES</text>
              <text x="400" y="579" text-anchor="middle" fill="#fff" font-family="Arial,sans-serif" font-size="18">{$name}</text>
              <text x="400" y="745" text-anchor="middle" fill="#fff" fill-opacity=".76" font-family="Arial,sans-serif" font-size="16" letter-spacing="4">SAMPLE PRODUCT {$productLabel} VIEW {$viewLabel}</text>
            </svg>
            SVG;

        Storage::disk('public')->put($path, $image);

        return $path;
    }
}
