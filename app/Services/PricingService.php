<?php

namespace App\Services;

use App\Models\DeliveryArea;
use App\Models\Offer;
use App\Models\ProductVariant;

class PricingService
{
    /** @return array{subtotal: string, discount: string, delivery_fee: string, total: string, line_discounts: array<int, string>} */
    public function quote(array $cart, ?DeliveryArea $area = null): array
    {
        $variants = ProductVariant::query()->with('product')->whereIn('id', array_keys($cart))->where('is_active', true)
            ->whereHas('product', fn ($query) => $query->published())->get();
        $offers = Offer::query()->where('is_active', true)->where(fn ($query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>=', now()))->get();
        $subtotalCents = 0;
        $discountCents = 0;
        $freeDelivery = false;
        $lineDiscounts = [];
        foreach ($variants as $variant) {
            $quantity = min(20, max(1, (int) $cart[$variant->id]));
            $lineCents = Money::toMinor($variant->price) * $quantity;
            $subtotalCents += $lineCents;
            $bestLineDiscount = 0;
            foreach ($offers as $offer) {
                if (($offer->product_id && $offer->product_id !== $variant->product_id)
                    || ($offer->category_id && $offer->category_id !== $variant->product->category_id)
                    || $quantity < $offer->minimum_quantity) {
                    continue;
                }
                if ($offer->type === 'percentage') {
                    $percentBasisPoints = min(10000, Money::toMinor($offer->value));
                    $bestLineDiscount = max($bestLineDiscount, min($lineCents, intdiv($lineCents * $percentBasisPoints, 10000)));
                } elseif (in_array($offer->type, ['fixed', 'bundle'], true)) {
                    $bestLineDiscount = max($bestLineDiscount, min($lineCents, Money::toMinor($offer->value)));
                } elseif ($offer->type === 'free_delivery') {
                    $freeDelivery = true;

                    continue;
                }
            }
            $discountCents += $bestLineDiscount;
            $lineDiscounts[$variant->id] = Money::decimal($bestLineDiscount);
        }
        $feeCents = $area ? Money::toMinor($area->fee) : 0;
        if ($freeDelivery) {
            $feeCents = 0;
        }
        if ($area?->free_delivery_threshold !== null && $subtotalCents >= Money::toMinor($area->free_delivery_threshold)) {
            $feeCents = 0;
        }

        return [
            'subtotal' => Money::decimal($subtotalCents),
            'discount' => Money::decimal(min($subtotalCents, $discountCents)),
            'delivery_fee' => Money::decimal($feeCents),
            'total' => Money::decimal(max(0, $subtotalCents - $discountCents) + $feeCents),
            'line_discounts' => $lineDiscounts,
        ];
    }
}
