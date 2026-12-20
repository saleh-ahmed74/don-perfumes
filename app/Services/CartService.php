<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\ProductVariant;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CartService
{
    /** @return array<int, int> */
    public function lines(): array
    {
        if (! auth()->check() && session()->has('cart_owner_id')) {
            session()->forget(['cart', 'cart_owner_id']);
        }

        $sessionLines = $this->normalize(session('cart', []));
        if ($sessionLines !== []) {
            $validIds = ProductVariant::query()->whereIn('id', array_keys($sessionLines))->where('is_active', true)
                ->whereHas('product', fn ($query) => $query->published())->pluck('id')->map(fn ($id) => (int) $id)->all();
            $sessionLines = array_intersect_key($sessionLines, array_flip($validIds));
        }
        if (auth()->check()) {
            $userId = (int) auth()->id();
            $cart = Cart::query()->firstOrCreate(['user_id' => $userId]);
            $databaseLines = $cart->items()->whereHas('variant', fn ($query) => $query->where('is_active', true)->whereHas('product', fn ($product) => $product->published()))
                ->pluck('quantity', 'product_variant_id')->map(fn ($quantity) => (int) $quantity)->all();

            $cartOwnerId = session('cart_owner_id');
            if ($cartOwnerId === null) {
                $merged = $databaseLines;
                foreach ($sessionLines as $variantId => $quantity) {
                    $merged[$variantId] = min(20, (int) ($merged[$variantId] ?? 0) + $quantity);
                }
            } else {
                $merged = $databaseLines;
            }

            if ($merged !== $databaseLines) {
                $this->persist($cart, $merged);
            }
            $sessionLines = $merged;
            session(['cart_owner_id' => $userId]);
        }
        session(['cart' => $sessionLines]);

        return $sessionLines;
    }

    public function add(int $variantId, int $quantity = 1): void
    {
        $variant = ProductVariant::query()->whereKey($variantId)->where('is_active', true)
            ->whereHas('product', fn ($query) => $query->published())->firstOrFail();
        $lines = $this->lines();
        $lines[$variant->id] = min(20, (int) ($lines[$variant->id] ?? 0) + max(1, min(20, $quantity)));
        $this->save($lines);
    }

    public function setQuantity(int $variantId, int $quantity): void
    {
        $lines = $this->lines();
        if (! isset($lines[$variantId])) {
            return;
        }
        if ($quantity < 1) {
            unset($lines[$variantId]);
        } else {
            $lines[$variantId] = min(20, $quantity);
        }
        $this->save($lines);
    }

    public function remove(int $variantId): void
    {
        $lines = $this->lines();
        unset($lines[$variantId]);
        $this->save($lines);
    }

    public function models(): Collection
    {
        $lines = $this->lines();

        return ProductVariant::query()->with('product')->whereIn('id', array_keys($lines))->where('is_active', true)
            ->whereHas('product', fn ($query) => $query->published())->get();
    }

    public function clear(): void
    {
        session()->forget(['cart', 'cart_owner_id']);
        if (auth()->check()) {
            Cart::query()->where('user_id', auth()->id())->first()?->items()->delete();
        }
    }

    private function save(array $lines): void
    {
        $lines = $this->normalize($lines);
        session(['cart' => $lines]);
        if (auth()->check()) {
            $userId = (int) auth()->id();
            $this->persist(Cart::query()->firstOrCreate(['user_id' => $userId]), $lines);
            session(['cart_owner_id' => $userId]);
        }
    }

    private function persist(Cart $cart, array $lines): void
    {
        DB::transaction(function () use ($cart, $lines): void {
            $cart->items()->whereNotIn('product_variant_id', array_keys($lines) ?: [0])->delete();
            foreach ($lines as $variantId => $quantity) {
                $cart->items()->updateOrCreate(['product_variant_id' => $variantId], ['quantity' => $quantity]);
            }
        });
    }

    /** @return array<int, int> */
    private function normalize(array $lines): array
    {
        $normalized = [];
        foreach ($lines as $variantId => $quantity) {
            if (filter_var($variantId, FILTER_VALIDATE_INT) === false || (int) $variantId < 1) {
                continue;
            }
            $quantity = (int) $quantity;
            if ($quantity > 0) {
                $normalized[(int) $variantId] = min(20, $quantity);
            }
        }

        return $normalized;
    }
}
