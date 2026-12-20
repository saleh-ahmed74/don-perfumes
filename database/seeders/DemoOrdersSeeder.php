<?php

namespace Database\Seeders;

use App\Models\AdminAuditLog;
use App\Models\DeliveryArea;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\ReturnRequest;
use App\Services\Money;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class DemoOrdersSeeder extends Seeder
{
    /**
     * Populate non-production order, payment, and return screens with labeled samples.
     */
    public function run(): void
    {
        $areas = DeliveryArea::query()->where('is_active', true)->orderByDesc('is_default')->get();
        $variants = ProductVariant::query()->with(['product.brandRelation', 'product.category'])
            ->where('is_active', true)
            ->whereHas('product', fn ($query) => $query->where('status', 'published'))
            ->orderBy('id')->get()->values();

        if ($areas->isEmpty() || $variants->count() < 2) {
            return;
        }

        $samples = [
            ['pending', 'unpaid', 'cod', 0],
            ['confirmed', 'unpaid', 'cod', 1],
            ['shipped', 'unpaid', 'cod', 2],
            ['delivered', 'paid', 'cod', 3],
            ['delivered', 'paid', 'instapay', 4],
            ['return_requested', 'paid', 'cod', 5, 'requested'],
            ['returned', 'paid', 'cod', 6, 'refunded'],
            ['cancelled', 'unpaid', 'cod', 7],
            ['pending', 'awaiting_review', 'instapay', 8],
            ['delivered', 'paid', 'cod', 9],
            ['rejected', 'rejected', 'vodafone_cash', 10],
            ['return_requested', 'paid', 'cod', 11, 'received'],
        ];

        foreach ($samples as $index => $sample) {
            [$status, $paymentStatus, $paymentMethod, $daysAgo] = $sample;
            $returnStatus = $sample[4] ?? null;
            $area = $areas[$index % $areas->count()];
            $firstVariant = $variants[$index % $variants->count()];
            $secondVariant = $variants[($index + 7) % $variants->count()];
            $selectedVariants = [$firstVariant, $secondVariant];
            $quantities = [1 + ($index % 2), 1];
            $subtotalCents = 0;
            $discountCents = 0;

            foreach ($selectedVariants as $variantIndex => $variant) {
                $lineCents = Money::toMinor($variant->price) * $quantities[$variantIndex];
                $subtotalCents += $lineCents;
                if ($variant->product->category?->slug === 'offers') {
                    $discountCents += intdiv($lineCents * 15, 100);
                }
            }

            $feeCents = Money::toMinor($area->fee);
            $number = 'DEMO-DP-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT);
            $createdAt = now()->subDays($daysAgo)->setTime(10 + ($index % 7), ($index * 7) % 60);
            $order = Order::updateOrCreate(['number' => $number], [
                'user_id' => null,
                'idempotency_key' => 'demo-order-'.$index,
                'public_token_hash' => hash('sha256', 'demo-order-confirmation-'.$index),
                'customer_name' => 'عميل تجريبي '.str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT),
                'phone' => '+201000000'.str_pad((string) (100 + $index), 3, '0', STR_PAD_LEFT),
                'area' => $area->name_ar,
                'delivery_area_id' => $area->id,
                'delivery_area_name' => $area->name_ar,
                'address' => 'عنوان تجريبي — بيانات غير حقيقية',
                'customer_note' => 'طلب تجريبي للوحة الإدارة — لا يتم شحنه.',
                'payment_method' => $paymentMethod,
                'payment_destination' => $paymentMethod === 'instapay' ? 'demo@instapay.test' : ($paymentMethod === 'vodafone_cash' ? '+201000000000' : null),
                'payment_status' => $paymentStatus,
                'status' => $status,
                'subtotal' => Money::decimal($subtotalCents),
                'discount' => Money::decimal($discountCents),
                'delivery_fee' => Money::decimal($feeCents),
                'total' => Money::decimal(max(0, $subtotalCents - $discountCents) + $feeCents),
                'consent_version' => 'demo-data',
                'consented_at' => $createdAt,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            $order->items()->delete();

            foreach ($selectedVariants as $variantIndex => $variant) {
                $quantity = $quantities[$variantIndex];
                $unitCents = Money::toMinor($variant->price);
                $lineCents = $unitCents * $quantity;
                $lineDiscount = $variant->product->category?->slug === 'offers' ? intdiv($lineCents * 15, 100) : 0;
                $order->items()->updateOrCreate(['product_variant_id' => $variant->id], [
                    'product_id' => $variant->product_id,
                    'product_name' => $variant->product->name_ar,
                    'brand_name' => $variant->product->brandRelation?->name_ar ?: $variant->product->brand,
                    'variant_name' => $variant->label_ar,
                    'variant_volume_ml' => $variant->volume_ml,
                    'variant_format' => $variant->format,
                    'variant_sku' => $variant->sku,
                    'unit_price' => Money::decimal($unitCents),
                    'quantity' => $quantity,
                    'line_total' => Money::decimal($lineCents),
                    'discount' => Money::decimal($lineDiscount),
                ]);
            }

            $order->statusHistory()->updateOrCreate(
                ['to_status' => $status, 'reason' => 'Demo sample order'],
                ['from_status' => null, 'created_at' => $createdAt, 'updated_at' => $createdAt],
            );
            $order->paymentHistory()->updateOrCreate(
                ['to_status' => $paymentStatus, 'reason' => 'Demo sample payment'],
                ['from_status' => null, 'created_at' => $createdAt, 'updated_at' => $createdAt],
            );

            if ($paymentStatus === 'awaiting_review') {
                $proofPath = 'demo-payment-proofs/demo-instalment.svg';
                Storage::disk('local')->put($proofPath, '<svg xmlns="http://www.w3.org/2000/svg" width="800" height="500" viewBox="0 0 800 500"><rect width="800" height="500" fill="#f8f4e8"/><rect x="35" y="35" width="730" height="430" rx="24" fill="white" stroke="#c39b37" stroke-width="4"/><text x="400" y="210" text-anchor="middle" font-family="Arial" font-size="36" fill="#35204f">DEMO PAYMENT PROOF</text><text x="400" y="275" text-anchor="middle" font-family="Arial" font-size="22" fill="#725c2e">SAMPLE FILE — NOT A REAL TRANSFER</text></svg>');
                $order->proofs()->updateOrCreate(['path' => $proofPath], [
                    'disk' => 'local',
                    'mime_type' => 'image/svg+xml',
                    'status' => 'awaiting_review',
                ]);
            }

            if ($returnStatus ?? null) {
                $returnAttributes = [
                    'user_id' => null,
                    'reason' => 'طلب إرجاع تجريبي — بيانات للتجربة فقط.',
                    'status' => $returnStatus,
                ];
                if ($returnStatus === 'refunded') {
                    $returnAttributes += [
                        'refund_amount' => number_format((float) $order->total, 2, '.', ''),
                        'refund_reference' => 'DEMO-REFUND-'.$index,
                        'decision_reason' => 'بيانات استرداد تجريبية.',
                        'decided_at' => $createdAt,
                        'received_at' => $createdAt,
                        'refunded_at' => $createdAt,
                    ];
                } elseif ($returnStatus === 'received') {
                    $returnAttributes += ['decided_at' => $createdAt, 'received_at' => $createdAt];
                }
                ReturnRequest::updateOrCreate(['order_id' => $order->id], $returnAttributes);
            }

            AdminAuditLog::firstOrCreate(
                ['entity_type' => 'order', 'entity_id' => $order->id, 'action' => 'demo_order_seeded'],
                ['changed_fields' => ['status', 'payment_status', 'total']],
            );
        }
    }
}
