<?php

use App\Models\DeliveryArea;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Services\CartService;
use App\Services\Money;
use App\Services\PricingService;
use App\Services\StoreSettingsService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new class extends Component {
    use WithFileUploads;

    public string $customerName = '';
    public string $phone = '';
    public ?int $deliveryAreaId = null;
    public string $address = '';
    public string $note = '';
    public bool $acceptPolicies = true;
    public string $paymentMethod = 'cod';
    public string $currency = 'ج.م';
    public $proof = null;
    public ?string $completedOrderNumber = null;

    public function render(): mixed
    {
        return parent::render()->layout('layouts::store');
    }

    public function mount(): void
    {
        session(['checkout_key' => (string) Str::uuid(), 'order_confirmation_token' => Str::random(64)]);
        $this->deliveryAreaId = DeliveryArea::query()->where('is_active', true)->where('is_default', true)->value('id');
        $this->currency = app(StoreSettingsService::class)->get('currency', 'ج.م');
        if (! array_key_exists('cod', $this->paymentMethods)) {
            $this->paymentMethod = array_key_first($this->paymentMethods) ?: '';
        }
    }

    public function getLinesProperty(): array
    {
        $cart = app(CartService::class)->lines();
        return ProductVariant::with('product')->whereIn('id', array_keys($cart))->where('is_active', true)
            ->whereHas('product', fn ($query) => $query->published())->get()
            ->map(fn ($variant) => ['variant' => $variant, 'quantity' => min(20, max(1, (int) $cart[$variant->id]))])->all();
    }

    public function getAreasProperty()
    {
        return DeliveryArea::query()->where('is_active', true)->orderByDesc('is_default')->orderBy('sort_order')->get();
    }

    public function getPaymentMethodsProperty(): array
    {
        $settings = app(StoreSettingsService::class);
        $methods = [];
        if ($settings->get('cod_enabled', '1') === '1') {
            $methods['cod'] = ['label' => 'الدفع عند الاستلام', 'destination' => null];
        }
        if ($settings->get('instapay_enabled', '0') === '1' && filled($settings->get('instapay_destination'))) {
            $methods['instapay'] = ['label' => 'InstaPay', 'destination' => $settings->get('instapay_destination')];
        }
        if ($settings->get('vodafone_enabled', '0') === '1' && filled($settings->get('vodafone_number'))) {
            $methods['vodafone_cash'] = ['label' => 'Vodafone Cash', 'destination' => $settings->get('vodafone_number')];
        }
        return $methods;
    }

    public function getQuoteProperty(): array
    {
        $area = $this->deliveryAreaId ? DeliveryArea::query()->where('is_active', true)->find($this->deliveryAreaId) : null;
        return app(PricingService::class)->quote(app(CartService::class)->lines(), $area);
    }

    public function updatedDeliveryAreaId(): void
    {
        unset($this->quote);
    }

    public function updatedPaymentMethod(): void
    {
        $this->resetValidation('proof');
    }

    public function switchLocale(string $locale): void
    {
        abort_unless(in_array($locale, ['ar', 'en'], true), 404);
        session(['store_locale' => $locale]);
        auth()->user()?->update(['locale' => $locale]);
        app()->setLocale($locale);
        $this->dispatch('locale-changed', locale: $locale);
    }

    public function placeOrder(): void
    {
        if ($this->completedOrderNumber) {
            return;
        }
        $methods = $this->paymentMethods;
        $validated = $this->validate([
            'customerName' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'regex:/^[0-9+()\-\s]{8,20}$/'],
            'deliveryAreaId' => ['required', 'integer', Rule::exists('delivery_areas', 'id')->where('is_active', true)],
            'address' => ['required', 'string', 'max:1000'],
            'note' => ['nullable', 'string', 'max:1000'],
            'acceptPolicies' => ['accepted'],
            'paymentMethod' => ['required', Rule::in(array_keys($methods))],
            'proof' => [$this->paymentMethod === 'cod' || app(StoreSettingsService::class)->get('proof_required', '1') !== '1' ? 'nullable' : 'required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ]);

        $idempotencyKey = session('checkout_key');
        if ($existing = Order::where('idempotency_key', $idempotencyKey)->first()) {
            $this->completedOrderNumber = $existing->number;
            return;
        }
        $cart = app(CartService::class)->lines();
        abort_if($cart === [], 422, 'سلة التسوق فارغة.');
        $area = DeliveryArea::query()->where('is_active', true)->findOrFail($validated['deliveryAreaId']);
        $publicToken = session('order_confirmation_token');
        abort_if(blank($publicToken) || blank($idempotencyKey), 419, 'انتهت جلسة الطلب. أعد تحميل صفحة الدفع.');
        $paymentDestination = $methods[$validated['paymentMethod']]['destination'];
        $proofPath = $validated['paymentMethod'] === 'cod' || ! $this->proof ? null : $this->proof->store('payment-proofs', 'local');

        try {
            $order = DB::transaction(function () use ($validated, $cart, $area, $publicToken, $idempotencyKey, $paymentDestination, $proofPath): Order {
                if ($existing = Order::where('idempotency_key', $idempotencyKey)->first()) {
                    return $existing;
                }
                $variants = ProductVariant::with(['product.brandRelation'])->whereIn('id', array_keys($cart))->where('is_active', true)
                    ->whereHas('product', fn ($query) => $query->published())->get();
                abort_if($variants->count() !== count($cart), 422, 'تغير أحد المنتجات. راجع السلة وحاول مرة أخرى.');
                $quote = app(PricingService::class)->quote($cart, $area);
                $order = Order::create([
                    'user_id' => auth()->id(), 'number' => 'DP-'.Str::upper(Str::random(10)),
                    'idempotency_key' => $idempotencyKey, 'public_token_hash' => hash('sha256', $publicToken),
                    'customer_name' => $validated['customerName'], 'phone' => $validated['phone'],
                    'area' => $area->name_ar, 'delivery_area_id' => $area->id, 'delivery_area_name' => $area->name_ar,
                    'address' => $validated['address'], 'customer_note' => $validated['note'] ?? null,
                    'payment_method' => $validated['paymentMethod'], 'payment_destination' => $paymentDestination,
                    'payment_status' => $validated['paymentMethod'] === 'cod' ? 'unpaid' : 'awaiting_review',
                    'status' => 'pending', 'subtotal' => $quote['subtotal'], 'discount' => $quote['discount'],
                    'delivery_fee' => $quote['delivery_fee'], 'total' => $quote['total'],
                    'consent_version' => 'store-policies-1', 'consented_at' => now(),
                ]);
                foreach ($variants as $variant) {
                    $quantity = min(20, max(1, (int) $cart[$variant->id]));
                    $unitCents = Money::toMinor($variant->price);
                    $lineCents = $unitCents * $quantity;
                    $lineDiscount = Money::toMinor($quote['line_discounts'][$variant->id] ?? '0.00');
                    $order->items()->create([
                        'product_id' => $variant->product_id, 'product_variant_id' => $variant->id,
                        'product_name' => $variant->product->name_ar, 'brand_name' => $variant->product->brandRelation?->name_ar ?: $variant->product->brand,
                        'variant_name' => $variant->label_ar, 'variant_volume_ml' => $variant->volume_ml,
                        'variant_format' => $variant->format, 'variant_sku' => $variant->sku,
                        'unit_price' => Money::decimal($unitCents), 'quantity' => $quantity,
                        'line_total' => Money::decimal($lineCents),
                        'discount' => Money::decimal($lineDiscount),
                    ]);
                }
                $order->statusHistory()->create(['to_status' => 'pending']);
                $order->paymentHistory()->create(['to_status' => $order->payment_status]);
                if ($proofPath) {
                    $order->proofs()->create([
                        'uploaded_by' => auth()->id(), 'disk' => 'local', 'path' => $proofPath,
                        'mime_type' => $this->proof->getMimeType(), 'status' => 'awaiting_review',
                    ]);
                }
                return $order;
            });
        } catch (UniqueConstraintViolationException $exception) {
            if ($proofPath) {
                \Illuminate\Support\Facades\Storage::disk('local')->delete($proofPath);
            }
            $order = Order::where('idempotency_key', $idempotencyKey)->first();
            if (! $order) {
                throw $exception;
            }
        } catch (Throwable $exception) {
            if ($proofPath) {
                \Illuminate\Support\Facades\Storage::disk('local')->delete($proofPath);
            }
            throw $exception;
        }

        if ($proofPath && ! $order->proofs()->where('path', $proofPath)->exists()) {
            \Illuminate\Support\Facades\Storage::disk('local')->delete($proofPath);
        }
        app(CartService::class)->clear();
        $this->completedOrderNumber = $order->number;
        $this->dispatch('checkout-complete', url: route('order.confirmation', $publicToken));
    }
}; ?>

@php($english = app()->getLocale() === 'en')
<div dir="{{ $english ? 'ltr' : 'rtl' }}" class="checkout-page">
    <header class="checkout-header"><a wire:navigate class="brand-mark" href="{{ route('home') }}"><span class="brand-seal">D</span><span><strong>Don Perfumes</strong><small>{{ $english ? 'Fine Fragrances' : 'عطور فاخرة' }}</small></span></a><div class="checkout-header-actions"><button class="locale-toggle" type="button" wire:click="switchLocale('{{ $english ? 'ar' : 'en' }}')">{{ $english ? 'العربية' : 'English' }}</button><a class="checkout-back" wire:navigate href="{{ route('home') }}">{{ $english ? 'Continue shopping' : 'العودة للتسوق' }}</a></div></header>
    @if ($completedOrderNumber)
        <main class="checkout-success"><div class="order-confetti" aria-hidden="true">@foreach (range(0, 27) as $confetti)<span style="--confetti-x: {{ round(cos(deg2rad($confetti * 137.5)) * (100 + ($confetti % 4) * 30)) }}px; --confetti-y: {{ round(sin(deg2rad($confetti * 137.5)) * (85 + ($confetti % 3) * 35)) }}px; --confetti-delay: {{ ($confetti % 6) * 0.025 }}s; --confetti-rotation: {{ $confetti * 47 }}deg"></span>@endforeach</div><span>✓</span><h1>{{ $english ? 'Your order is received' : 'تم استلام طلبك' }}</h1><p>{{ $english ? 'Order number' : 'رقم الطلب' }} <strong>{{ $completedOrderNumber }}</strong></p><p>{{ $paymentMethod === 'cod' ? ($english ? 'Cash on delivery.' : 'الدفع عند الاستلام.') : ($english ? 'Payment proof received. The order is awaiting review.' : 'تم استلام بيانات التحويل، الطلب بانتظار مراجعة الدفع.') }}</p><a wire:navigate class="gold-button" href="{{ route('home') }}">{{ $english ? 'Back to store' : 'العودة للرئيسية' }}</a></main>
    @else
        <main class="checkout-layout"><section class="checkout-form"><h1>{{ $english ? 'Checkout' : 'إتمام الطلب' }}</h1><p class="checkout-lead">{{ $english ? 'Enter your delivery details to place the order.' : 'أدخل بيانات التوصيل لإرسال طلبك.' }}</p>
            @if ($this->areas->isEmpty())<div class="configuration-notice">التوصيل غير مهيأ بعد. يرجى التواصل مع المتجر قبل إتمام الطلب.</div>@else
            <form wire:submit="placeOrder"><div class="checkout-fields">
                <label>{{ $english ? 'Full name' : 'الاسم بالكامل' }}<input wire:model="customerName" autocomplete="name">@error('customerName')<small>{{ $message }}</small>@enderror</label>
                <label>{{ $english ? 'Phone number' : 'رقم الهاتف' }}<input wire:model="phone" inputmode="tel" autocomplete="tel">@error('phone')<small>{{ $message }}</small>@enderror</label>
                <label>{{ $english ? 'Delivery area' : 'منطقة التوصيل' }}<select wire:model.live="deliveryAreaId"><option value="">{{ $english ? 'Choose area' : 'اختر المنطقة' }}</option>@foreach ($this->areas as $area)<option value="{{ $area->id }}">{{ $english ? ($area->name_en ?: $area->name_ar) : $area->name_ar }} — {{ number_format((float) $area->fee, 2) }} {{ $currency }}</option>@endforeach</select>@error('deliveryAreaId')<small>{{ $message }}</small>@enderror</label>
                <label>{{ $english ? 'Full address' : 'العنوان بالتفصيل' }}<textarea wire:model="address" rows="3" autocomplete="street-address"></textarea>@error('address')<small>{{ $message }}</small>@enderror</label>
                <label>{{ $english ? 'Notes (optional)' : 'ملاحظات (اختياري)' }}<textarea wire:model="note" rows="2"></textarea></label>
            </div><h2 class="checkout-section-title">{{ $english ? 'Payment method' : 'طريقة الدفع' }}</h2><div class="payment-options">@foreach ($this->paymentMethods as $method => $config)<label class="payment-option"><input type="radio" wire:model.live="paymentMethod" value="{{ $method }}"><span><strong>{{ $english ? ['cod' => 'Cash on delivery', 'instapay' => 'InstaPay', 'vodafone_cash' => 'Vodafone Cash'][$method] : $config['label'] }}</strong>@if ($method === 'cod')<small>{{ $english ? 'Pay when your order arrives' : 'ادفع قيمة الطلب عند استلامه' }}</small>@else<small>{{ $config['destination'] }}</small>@endif</span>@if ($paymentMethod === $method)<b>✓</b>@endif</label>@endforeach</div>
            @if ($paymentMethod === 'vodafone_cash' && ! empty($this->paymentMethods[$paymentMethod]['destination']))<button class="copy-destination" type="button" data-value="{{ $this->paymentMethods[$paymentMethod]['destination'] }}" onclick="navigator.clipboard.writeText(this.dataset.value)">نسخ رقم Vodafone Cash</button>@endif
            @if ($paymentMethod !== 'cod' && app(StoreSettingsService::class)->get('proof_required', '1') === '1')<label class="proof-upload">إرفاق إثبات الدفع (صورة أو PDF)<input type="file" wire:model="proof" accept="image/jpeg,image/png,image/webp,application/pdf">@error('proof')<small>{{ $message }}</small>@enderror</label>@endif
            <details class="policy-details"><summary>{{ $english ? 'Terms, returns and delivery policies' : 'الشروط وسياسة الاستبدال والتوصيل' }}</summary><p>{{ $english ? 'Review the store policies before placing your order.' : 'راجع سياسات المتجر قبل إرسال طلبك.' }}</p><a wire:navigate href="{{ route('page.show', 'terms') }}">{{ $english ? 'Terms' : 'الشروط' }}</a> · <a wire:navigate href="{{ route('page.show', 'returns') }}">{{ $english ? 'Returns' : 'الاستبدال والإرجاع' }}</a> · <a wire:navigate href="{{ route('page.show', 'shipping') }}">{{ $english ? 'Delivery' : 'التوصيل' }}</a></details>
            <p class="consent-note">{{ $english ? 'By placing your order, you confirm your delivery information and agree to the store policies.' : 'بإرسال الطلب، تؤكد صحة بيانات التوصيل وتوافق على سياسات المتجر.' }}</p>
            <button class="gold-button submit-order" type="submit" wire:loading.attr="disabled">تأكيد الطلب　 ←</button></form>@endif
        </section><aside class="checkout-summary"><h2>ملخص الطلب</h2>@forelse ($this->lines as $line)<div class="summary-line"><div><strong>{{ $line['variant']->product->name_ar }}</strong><small>{{ $line['variant']->label_ar }} × {{ $line['quantity'] }}</small></div><b>{{ number_format((float) $line['variant']->price * $line['quantity'], 2) }} {{ $currency }}</b></div>@empty<p>سلة التسوق فارغة.</p>@endforelse<div class="summary-total"><span>المجموع الفرعي</span><strong>{{ $this->quote['subtotal'] }} {{ $currency }}</strong></div><div class="summary-total"><span>الخصم</span><strong>− {{ $this->quote['discount'] }} {{ $currency }}</strong></div><div class="summary-total"><span>التوصيل</span><strong>{{ $this->quote['delivery_fee'] }} {{ $currency }}</strong></div><div class="summary-total final-total"><span>الإجمالي</span><strong>{{ $this->quote['total'] }} {{ $currency }}</strong></div></aside></main>
    @endif
</div>
