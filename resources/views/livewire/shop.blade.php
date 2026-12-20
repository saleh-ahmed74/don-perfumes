<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\CartService;
use App\Services\StoreSettingsService;
use Livewire\Volt\Component;
use Livewire\Attributes\Computed;

new class extends Component {
    public string $search = '';
    public ?int $categoryId = null;
    public ?int $selectedProductId = null;
    public ?int $selectedVariantId = null;
    public int $selectedImageIndex = 0;
    public array $cardImageIndexes = [];
    public int $modalQuantity = 1;
    public string $currency = 'ج.م';

    public function render(): mixed
    {
        return parent::render()->layout('layouts::store');
    }

    public function mount(?string $slug = null): void
    {
        $this->currency = app(StoreSettingsService::class)->get('currency', 'ج.م');
        app(CartService::class)->lines();
        if ($slug !== null) {
            $this->categoryId = Category::active()->where('slug', $slug)->value('id');
            abort_if($this->categoryId === null, 404);
        }
    }

    #[Computed]
    public function categories()
    {
        return Category::active()->orderBy('sort_order')->get();
    }

    #[Computed]
    public function products()
    {
        return Product::published()->with(['category', 'brandRelation', 'images', 'variants' => fn ($query) => $query->where('is_active', true)])
            ->when($this->categoryId, fn ($query) => $query->where('category_id', $this->categoryId))
            ->when(trim($this->search) !== '', fn ($query) => $query->where(function ($nested): void {
                $term = '%'.trim($this->search).'%';
                $nested->where('name_ar', 'like', $term)->orWhere('name_en', 'like', $term)
                    ->orWhere('brand', 'like', $term)->orWhere('short_description_ar', 'like', $term);
            }))
            ->orderByDesc('is_featured')->orderBy('sort_order')->paginate(20);
    }

    #[Computed]
    public function cart()
    {
        $lines = session('cart', []);
        $variants = ProductVariant::with('product')->whereIn('id', array_keys($lines))->where('is_active', true)
            ->whereHas('product', fn ($query) => $query->published())
            ->get();

        return $variants->map(fn (ProductVariant $variant) => [
            'variant' => $variant,
            'quantity' => min(20, max(1, (int) ($lines[$variant->id] ?? 1))),
        ]);
    }

    #[Computed]
    public function cartTotal(): string
    {
        return number_format($this->cart->sum(fn ($line) => (float) $line['variant']->price * $line['quantity']), 2, '.', '');
    }

    public function openDetails(int $productId): void
    {
        $this->selectedProductId = $productId;
        $this->selectedVariantId = ProductVariant::where('product_id', $productId)->where('is_active', true)->orderBy('sort_order')->value('id');
        $this->selectedImageIndex = 0;
        $this->modalQuantity = 1;
    }

    public function selectProductImage(int $index): void
    {
        $product = $this->selectedProduct;
        $imageCount = $product?->images->count() ?? 0;
        if ($product?->image_path && ! $product->images->contains('path', $product->image_path)) {
            $imageCount++;
        }
        if ($index >= 0 && $index < $imageCount) {
            $this->selectedImageIndex = $index;
        }
    }

    public function moveProductImage(int $productId, int $delta): void
    {
        abort_unless(in_array($delta, [-1, 1], true), 404);

        $product = Product::published()->with('images')->findOrFail($productId);
        $images = $product->images->pluck('path')->filter()->unique()->values();

        if ($product->image_path && ! $images->contains($product->image_path)) {
            $images->prepend($product->image_path);
        }

        if ($images->count() < 2) {
            return;
        }

        $currentIndex = $this->cardImageIndexes[$productId] ?? 0;
        $this->cardImageIndexes[$productId] = ($currentIndex + $delta + $images->count()) % $images->count();
    }

    public function moveSelectedProductImage(int $delta): void
    {
        $product = $this->selectedProduct;

        if (! $product || ! in_array($delta, [-1, 1], true)) {
            return;
        }

        $imageCount = $product->images->pluck('path')->filter()->unique()->count();

        if ($product->image_path && ! $product->images->contains('path', $product->image_path)) {
            $imageCount++;
        }

        if ($imageCount > 1) {
            $this->selectedImageIndex = ($this->selectedImageIndex + $delta + $imageCount) % $imageCount;
        }
    }

    public function switchLocale(string $locale): void
    {
        abort_unless(in_array($locale, ['ar', 'en'], true), 404);
        session(['store_locale' => $locale]);
        auth()->user()?->update(['locale' => $locale]);
        app()->setLocale($locale);
        $this->dispatch('locale-changed', locale: $locale);
    }

    public function addToCart(int $variantId, int $quantity = 1): void
    {
        app(CartService::class)->add($variantId, max(1, min(20, $quantity)));
        $variant = ProductVariant::with('product')->findOrFail($variantId);
        unset($this->cart, $this->cartTotal);
        $this->dispatch('cart-added', name: $variant->product->name_ar, price: number_format((float) $variant->price, 2), image: $variant->product->image_path ? asset('storage/'.$variant->product->image_path) : null);
    }

    public function changeQuantity(int $variantId, int $delta): void
    {
        $lines = app(CartService::class)->lines();
        app(CartService::class)->setQuantity($variantId, (int) ($lines[$variantId] ?? 1) + $delta);
        unset($this->cart, $this->cartTotal);
    }

    public function removeFromCart(int $variantId): void
    {
        app(CartService::class)->remove($variantId);
        unset($this->cart, $this->cartTotal);
    }

    public function cartQuantity(int $variantId): int
    {
        return (int) (session('cart', [])[$variantId] ?? 0);
    }

    public function getSelectedProductProperty(): ?Product
    {
        return $this->selectedProductId ? Product::published()->with(['category', 'brandRelation', 'images', 'variants' => fn ($query) => $query->where('is_active', true)])->find($this->selectedProductId) : null;
    }
}; ?>

@php($storeSettings = app(StoreSettingsService::class)->all())
@php($english = app()->getLocale() === 'en')
@php($productSchema = $this->products->getCollection()->map(fn ($product) => [
    '@type' => 'Product',
    'name' => $product->name_ar,
    'description' => $product->short_description_ar,
    'image' => $product->image_path ? asset('storage/'.$product->image_path) : null,
    'brand' => $product->brandRelation?->name_ar ?: $product->brand,
    'offers' => ['@type' => 'AggregateOffer', 'priceCurrency' => $storeSettings['currency_code'] ?? 'EGP', 'lowPrice' => $product->variants->min('price'), 'highPrice' => $product->variants->max('price'), 'offerCount' => $product->variants->count()],
])->all())
<div dir="{{ $english ? 'ltr' : 'rtl' }}" class="store-shell">
    <header class="store-header">
        <a wire:navigate class="brand-mark" href="{{ route('home') }}">@if (! empty($storeSettings['logo_path']))<img class="store-logo" src="{{ asset('storage/'.$storeSettings['logo_path']) }}" alt="{{ $storeSettings['brand_name'] ?? 'Don Perfumes' }}">@else<span class="brand-seal">D</span>@endif<span><strong>{{ $storeSettings['brand_name'] ?? 'Don Perfumes' }}</strong><small>{{ $english ? 'Fine Fragrances' : 'عطور فاخرة' }}</small></span></a>
        <div class="center-navigation"><nav class="main-nav"><a wire:navigate href="{{ route('home') }}">{{ $english ? 'Home' : 'الرئيسية' }}</a><a wire:navigate href="{{ route('home') }}#products">{{ $english ? 'Products' : 'المنتجات' }}</a><a wire:navigate href="{{ route('contact') }}">{{ $english ? 'Contact' : 'تواصل معنا' }}</a>@auth @if (auth()->user()->is_admin)<a wire:navigate class="admin-shortcut" href="{{ route('admin.dashboard') }}">{{ $english ? 'Admin' : 'الإدارة' }}</a>@endif @endauth</nav><div class="social-links">@foreach (['tiktok' => '♪', 'instagram' => '◎', 'facebook' => 'f', 'youtube' => '▶', 'linkedin' => 'in'] as $network => $icon)@if (! empty($storeSettings['social_'.$network]))<a class="social-icon {{ $network }}" href="{{ $storeSettings['social_'.$network] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ ucfirst($network) }}">{{ $icon }}</a>@else<span class="social-icon {{ $network }}" aria-label="{{ ucfirst($network) }}">{{ $icon }}</span>@endif @endforeach</div></div>
        <button class="locale-toggle" type="button" wire:click="switchLocale('{{ $english ? 'ar' : 'en' }}')">{{ $english ? 'العربية' : 'English' }}</button>
        <button class="cart-button" wire:click="$dispatch('open-cart')" aria-label="{{ $english ? 'Open cart' : 'عرض السلة' }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2l2.2 11.1a2 2 0 0 0 2 1.6h8.6a2 2 0 0 0 1.9-1.4L21 9H6M10 20h.01M18 20h.01"/></svg><span>{{ $this->cart->sum('quantity') }}</span></button>
    </header>

    <main>
        @if (! empty($storeSettings['hero_path']))<div class="hero-image"><img src="{{ asset('storage/'.$storeSettings['hero_path']) }}" alt="{{ $storeSettings['homepage_title_ar'] ?? 'Don Perfumes' }}"></div>@endif
        <section class="intro"><p class="eyebrow">{{ $storeSettings['brand_name'] ?? 'DON PERFUMES' }}</p><h1>{{ $english ? ($storeSettings['homepage_title_en'] ?? 'Fine and Original Fragrances') : ($storeSettings['homepage_title_ar'] ?? 'عطور فاخرة وأصلية') }}</h1>@php($subtitle = $english ? ($storeSettings['homepage_subtitle_en'] ?? '') : ($storeSettings['homepage_subtitle_ar'] ?? ''))@if ($subtitle !== '')<p>{{ $subtitle }}</p>@endif</section>
        <div class="catalog-tools">
            <label class="search-box"><span>⌕</span><input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ $english ? 'Search products by name...' : 'ابحث عن منتج بالاسم...' }}" aria-label="{{ $english ? 'Search products' : 'ابحث عن منتج' }}"></label>
            <div class="category-strip"><button wire:click="$set('categoryId', null)" @class(['active' => ! $categoryId])>{{ $english ? 'All' : 'الكل' }}</button>@foreach ($this->categories as $category)<button wire:click="$set('categoryId', {{ $category->id }})" @class(['active' => $categoryId === $category->id])>{{ $english ? ($category->name_en ?: $category->name_ar) : $category->name_ar }}</button>@endforeach</div>
        </div>

        <section id="products" class="catalog-section"><div class="section-heading"><h2>{{ $english ? 'Fragrance Collection' : 'تشكيلة العطور' }}</h2><span>{{ $this->products->total() }} {{ $english ? 'products' : 'منتج' }}</span></div>
            @if ($this->products->isEmpty())
                <div class="empty-state"><span>✦</span><h3>منتجات مميزة بانتظارك</h3><p>سيتم عرض المنتجات هنا عند إضافتها من لوحة الإدارة.</p></div>
            @else
                <div class="product-grid">@foreach ($this->products as $product)
                    @php($variant = $product->variants->first())
                    @php($cardImages = $product->images->pluck('path')->filter()->unique()->values())
                    @if ($product->image_path && ! $cardImages->contains($product->image_path))
                        @php($cardImages->prepend($product->image_path))
                    @endif
                    @php($cardImageIndex = ($this->cardImageIndexes[$product->id] ?? 0) % max(1, $cardImages->count()))
                    @php($cardImage = $product->images->firstWhere('path', $cardImages->get($cardImageIndex)))
                    <article class="product-card" wire:key="product-{{ $product->id }}">
                        <div class="product-image">
                            <button class="product-image-open" wire:click="openDetails({{ $product->id }})" aria-label="{{ $english ? 'View details for ' : 'عرض تفاصيل ' }}{{ $english ? ($product->name_en ?: $product->name_ar) : $product->name_ar }}">
                                @if ($cardImages->isNotEmpty())<img src="{{ asset('storage/'.$cardImages[$cardImageIndex]) }}" alt="{{ $cardImage?->alt_ar ?: ($product->image_alt_ar ?: $product->name_ar) }}" loading="lazy" width="600" height="600">@else<div class="image-placeholder"><span>DON</span><small>PERFUMES</small></div>@endif
                                <span class="image-overlay">◉ {{ $english ? 'View details' : 'عرض التفاصيل' }}</span>
                            </button>
                            @if ($cardImages->count() > 1)
                                <button type="button" class="gallery-arrow gallery-arrow-prev" wire:click.stop="moveProductImage({{ $product->id }}, -1)" aria-label="{{ $english ? 'Previous product image' : 'الصورة السابقة' }}">‹</button>
                                <span class="gallery-count" aria-live="polite">{{ $cardImageIndex + 1 }} / {{ $cardImages->count() }}</span>
                                <button type="button" class="gallery-arrow gallery-arrow-next" wire:click.stop="moveProductImage({{ $product->id }}, 1)" aria-label="{{ $english ? 'Next product image' : 'الصورة التالية' }}">›</button>
                            @endif
                        </div>
                        <div class="product-content"><div class="product-meta">{{ $english ? ($product->category?->name_en ?: ($product->brand ?: 'Fragrance')) : ($product->category?->name_ar ?: ($product->brand ?: 'عطر فاخر')) }}</div><h3>{{ $english ? ($product->name_en ?: $product->name_ar) : $product->name_ar }}</h3><p>{{ $english ? ($product->short_description_en ?: $product->short_description_ar) : $product->short_description_ar }}</p><div class="product-price">{{ number_format((float) $variant->price, 2) }} <small>{{ $currency }}</small></div>@if ($this->cartQuantity($variant->id))<div class="card-cart-state"><button wire:click="changeQuantity({{ $variant->id }}, -1)" wire:loading.attr="disabled" wire:target="changeQuantity({{ $variant->id }}, -1)" aria-label="{{ $english ? 'Decrease quantity' : 'إنقاص الكمية' }}">−</button><span>{{ $this->cartQuantity($variant->id) }} {{ $english ? 'in cart' : 'في السلة' }}</span><button wire:click="addToCart({{ $variant->id }})" wire:loading.attr="disabled" wire:target="addToCart({{ $variant->id }})" aria-label="{{ $english ? 'Increase quantity' : 'زيادة الكمية' }}">＋</button><button class="remove-line remove-cart-item" wire:click="removeFromCart({{ $variant->id }})" aria-label="{{ $english ? 'Remove from cart' : 'حذف من السلة' }}" title="{{ $english ? 'Remove item' : 'حذف المنتج' }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M10 11v6m4-6v6M6 7l1 14h10l1-14M9 7V4h6v3"/></svg></button></div>@else<button class="gold-button" wire:click="addToCart({{ $variant->id }})" wire:loading.attr="disabled" wire:target="addToCart({{ $variant->id }})">＋ <span>{{ $english ? 'Add to cart' : 'أضف للسلة' }}</span></button>@endif</div>
                    </article>
                @endforeach</div>
                <div class="pagination">{{ $this->products->links() }}</div>
            @endif
        </section>
    </main>

    <footer id="footer"><strong>{{ $storeSettings['brand_name'] ?? 'Don Perfumes' }}</strong><span>{{ $english ? 'Fine Fragrances' : 'عطور فاخرة' }}</span></footer>

    @if ($productSchema !== [])<script type="application/ld+json">@json(['@context' => 'https://schema.org', '@graph' => $productSchema], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)</script>@endif

    @php($selectedProduct = $this->selectedProduct)
    @if ($selectedProduct)
        <div class="modal-backdrop" wire:click.self="$set('selectedProductId', null)" x-data @keydown.escape.window="$wire.set('selectedProductId', null)" role="presentation">
            <section class="product-modal" wire:key="product-modal-{{ $selectedProduct->id }}" role="dialog" aria-modal="true" aria-labelledby="product-modal-title">
                <button class="modal-close" wire:click="$set('selectedProductId', null)" aria-label="{{ $english ? 'Close details' : 'إغلاق' }}">×</button>
                @php($modalImages = collect())
                @if ($selectedProduct->image_path)
                    @php($modalImages->push(['path' => $selectedProduct->image_path, 'alt' => $selectedProduct->image_alt_ar ?: $selectedProduct->name_ar]))
                @endif
                @foreach ($selectedProduct->images as $productImage)
                    @if ($productImage->path !== $selectedProduct->image_path)
                        @php($modalImages->push(['path' => $productImage->path, 'alt' => $productImage->alt_ar ?: $selectedProduct->name_ar]))
                    @endif
                @endforeach
                @php($selectedModalImage = $modalImages->get($selectedImageIndex) ?: $modalImages->first())
                <div class="modal-photo">@if ($selectedModalImage)<img class="modal-main-image" src="{{ asset('storage/'.$selectedModalImage['path']) }}" alt="{{ $selectedModalImage['alt'] }}">@else<div class="image-placeholder"><span>DON</span></div>@endif @if ($modalImages->count() > 1)<button type="button" class="gallery-arrow modal-gallery-prev" wire:click="moveSelectedProductImage(-1)" aria-label="{{ $english ? 'Previous product image' : 'الصورة السابقة' }}">‹</button><button type="button" class="gallery-arrow modal-gallery-next" wire:click="moveSelectedProductImage(1)" aria-label="{{ $english ? 'Next product image' : 'الصورة التالية' }}">›</button><div class="modal-thumbnails" aria-label="{{ $english ? 'Product images' : 'صور المنتج' }}">@foreach ($modalImages as $imageIndex => $image)<button type="button" @class(['active' => $selectedImageIndex === $imageIndex]) wire:click="selectProductImage({{ $imageIndex }})" aria-label="{{ $english ? 'Show image' : 'عرض الصورة' }} {{ $imageIndex + 1 }}"><img src="{{ asset('storage/'.$image['path']) }}" alt=""></button>@endforeach</div>@endif</div>
                <div class="modal-info"><span class="eyebrow">{{ $english ? ($selectedProduct->category?->name_en ?: $selectedProduct->brand) : ($selectedProduct->category?->name_ar ?: $selectedProduct->brand) }}</span><h2 id="product-modal-title">{{ $english ? ($selectedProduct->name_en ?: $selectedProduct->name_ar) : $selectedProduct->name_ar }}</h2><p>{{ $english ? ($selectedProduct->description_en ?: $selectedProduct->short_description_en ?: $selectedProduct->description_ar) : ($selectedProduct->description_ar ?: $selectedProduct->short_description_ar) }}</p>
                    <label class="field-label" for="variant-select">{{ $english ? 'Size or format' : 'الحجم أو النوع' }}</label><select id="variant-select" wire:model.live="selectedVariantId">@foreach ($selectedProduct->variants as $variant)<option value="{{ $variant->id }}">{{ $english ? ($variant->label_en ?: $variant->label_ar) : $variant->label_ar }} — {{ number_format((float) $variant->price, 2) }} {{ $currency }}</option>@endforeach</select>
                    @php($chosenVariant = $selectedProduct->variants->firstWhere('id', (int) $selectedVariantId) ?: $selectedProduct->variants->first())
                    <div class="modal-price">{{ number_format((float) $chosenVariant->price, 2) }} <small>{{ $currency }}</small></div><div class="qty-control"><span>{{ $english ? 'Quantity' : 'الكمية' }}</span><button wire:click="$set('modalQuantity', {{ max(1, $modalQuantity - 1) }})">−</button><strong>{{ $modalQuantity }}</strong><button wire:click="$set('modalQuantity', {{ min(20, $modalQuantity + 1) }})">＋</button></div><p class="line-total">{{ $english ? 'Total:' : 'الإجمالي:' }} {{ number_format((float) $chosenVariant->price * $modalQuantity, 2) }} {{ $currency }}</p>
                    <button class="gold-button modal-add" wire:click="addToCart({{ $selectedVariantId }}, {{ $modalQuantity }})" wire:loading.attr="disabled" wire:target="addToCart({{ $selectedVariantId }}, {{ $modalQuantity }})">{{ $english ? 'Add to cart' : 'أضف إلى السلة' }}　 🛒</button>
                </div>
            </section>
        </div>
    @endif

    <aside class="cart-drawer" x-data="{open:{{ request()->boolean('openCart') ? 'true' : 'false' }}}" x-on:open-cart.window="open=true" x-show="open" x-cloak @keydown.escape.window="open=false">
        <div class="drawer-shade" @click="open=false"></div><section class="drawer-panel" aria-label="{{ $english ? 'Shopping cart' : 'سلة التسوق' }}"><header><h2>{{ $english ? 'Your cart' : 'سلة التسوق' }}</h2><button @click="open=false" aria-label="{{ $english ? 'Close cart' : 'إغلاق السلة' }}">×</button></header>
            <div class="cart-lines">@forelse ($this->cart as $line)<article class="cart-line">@if ($line['variant']->product->image_path)<img class="cart-thumb" src="{{ asset('storage/'.$line['variant']->product->image_path) }}" alt="">@endif<div><strong>{{ $english ? ($line['variant']->product->name_en ?: $line['variant']->product->name_ar) : $line['variant']->product->name_ar }}</strong><small>{{ $english ? ($line['variant']->label_en ?: $line['variant']->label_ar) : $line['variant']->label_ar }}</small><b>{{ number_format((float) $line['variant']->price, 2) }} {{ $currency }}</b><div class="qty-control"><button wire:click="changeQuantity({{ $line['variant']->id }}, -1)">−</button><strong>{{ $line['quantity'] }}</strong><button wire:click="changeQuantity({{ $line['variant']->id }}, 1)">＋</button><button class="remove-line remove-cart-item" wire:click="removeFromCart({{ $line['variant']->id }})" aria-label="{{ $english ? 'Remove item' : 'حذف المنتج' }}" title="{{ $english ? 'Remove item' : 'حذف المنتج' }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M10 11v6m4-6v6M6 7l1 14h10l1-14M9 7V4h6v3"/></svg></button></div></div></article>@empty<p class="empty-cart">{{ $english ? 'Your cart is empty.' : 'سلتك فارغة حالياً' }}</p>@endforelse</div>
            <footer><div><span>{{ $english ? 'Subtotal' : 'الإجمالي' }}</span><strong>{{ $this->cartTotal }} {{ $currency }}</strong></div><a wire:navigate class="gold-button" href="{{ route('checkout') }}">{{ $english ? 'Checkout' : 'إتمام الطلب' }}</a></footer>
        </section>
    </aside>
    <div class="toast-stack" x-data="{items:[],add(detail){const item={id:Date.now()+Math.random(),...detail};this.items=[...this.items,item];setTimeout(()=>this.remove(item.id),4200)},remove(id){this.items=this.items.filter(item=>item.id!==id)}}" x-on:cart-added.window="add($event.detail)" aria-live="polite" aria-relevant="additions">
        <template x-for="notice in items" :key="notice.id"><article class="toast" x-transition><button @click="remove(notice.id)" aria-label="{{ $english ? 'Dismiss notification' : 'إغلاق الإشعار' }}">×</button><strong>✓ {{ $english ? 'Added to cart' : 'تمت الإضافة إلى السلة' }}</strong><div class="toast-product"><img x-show="notice.image" :src="notice.image" alt=""><span x-text="notice.name"></span></div><b><span x-text="notice.price"></span> {{ $currency }}</b><a href="#" @click.prevent="$dispatch('open-cart');remove(notice.id)">{{ $english ? 'View cart' : 'عرض السلة' }}</a><i></i></article></template>
    </div>
</div>
