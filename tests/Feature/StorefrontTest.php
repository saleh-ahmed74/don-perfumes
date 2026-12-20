<?php

use App\Models\Category;
use App\Models\DeliveryArea;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\CartService;
use Livewire\Volt\Volt;

function createPublishedPerfume(): ProductVariant
{
    $category = Category::create(['name_ar' => 'عطور للجنسين', 'slug' => 'unisex-test']);
    $product = Product::create([
        'category_id' => $category->id, 'name_ar' => 'عطر تجريبي', 'slug' => 'test-perfume',
        'short_description_ar' => 'وصف تجريبي', 'status' => 'published',
    ]);

    return ProductVariant::create(['product_id' => $product->id, 'label_ar' => '6 مل', 'price' => '140.00', 'is_active' => true]);
}

test('the home page shows published catalog items and excludes drafts', function () {
    $variant = createPublishedPerfume();
    Product::create(['name_ar' => 'مسودة', 'slug' => 'draft-perfume', 'status' => 'draft']);

    $this->get('/')->assertOk()->assertSee('عطر تجريبي')->assertDontSee('مسودة')->assertSee('social-icon tiktok')->assertSee('social-icon instagram');
    $this->get('/api/products')->assertOk()->assertJsonPath('data.0.name_ar', 'عطر تجريبي');
    $this->assertDatabaseHas('product_variants', ['id' => $variant->id, 'price' => '140.00']);
});

test('products in inactive categories stay out of the storefront and catalog API', function () {
    $variant = createPublishedPerfume();
    $variant->product->category->update(['is_active' => false]);

    $this->get('/')->assertOk()->assertDontSee('عطر تجريبي');
    $this->get('/api/products')->assertOk()->assertJsonCount(0, 'data');
});

test('opening product details renders the selected product and active variants', function () {
    $variant = createPublishedPerfume();

    Volt::test('shop')
        ->call('openDetails', $variant->product_id)
        ->assertSet('selectedProductId', $variant->product_id)
        ->assertSee('variant-select')
        ->assertSee('6 مل');
});

test('product details can switch between every gallery image', function () {
    $variant = createPublishedPerfume();
    ProductImage::create(['product_id' => $variant->product_id, 'path' => 'products/second.jpg', 'alt_ar' => 'الصورة الثانية', 'sort_order' => 1]);
    ProductImage::create(['product_id' => $variant->product_id, 'path' => 'products/third.jpg', 'alt_ar' => 'الصورة الثالثة', 'sort_order' => 2]);

    Volt::test('shop')
        ->call('openDetails', $variant->product_id)
        ->assertSee('modal-thumbnails')
        ->call('selectProductImage', 1)
        ->assertSet('selectedImageIndex', 1);
});

test('the storefront cart can decrease quantity directly from a product card', function () {
    $variant = createPublishedPerfume();
    session(['cart' => [$variant->id => 2]]);

    Volt::test('shop')->call('changeQuantity', $variant->id, -1);

    expect(session('cart'))->toBe([$variant->id => 1]);
});

test('locale switching updates the storefront without redirecting and contact is available', function () {
    Volt::test('shop')
        ->call('switchLocale', 'en')
        ->assertSee('Home')
        ->assertSee('Contact')
        ->assertDispatched('locale-changed');

    $this->assertSame('en', session('store_locale'));
    $this->get('/contact')->assertOk()->assertSee('Contact us')->assertSee('favicon.svg')->assertSee('floating-whatsapp');
});

test('an authenticated cart merges guest quantities once and does not inflate an item', function () {
    $variant = createPublishedPerfume();
    $user = User::factory()->create();
    session(['cart' => [$variant->id => 1]]);
    $this->actingAs($user);

    $cart = app(CartService::class);

    expect($cart->lines())->toBe([$variant->id => 1])
        ->and($cart->lines())->toBe([$variant->id => 1]);

    $cart->add($variant->id);

    expect($cart->lines())->toBe([$variant->id => 2]);
});

test('checkout calculates trusted totals and saves an immutable product snapshot', function () {
    $variant = createPublishedPerfume();
    $area = DeliveryArea::create(['name_ar' => 'القاهرة', 'fee' => '0.00', 'is_active' => true, 'is_default' => true]);
    session(['cart' => [$variant->id => 2]]);

    Volt::test('checkout')
        ->assertDontSee('أوافق على الشروط وسياسات المتجر')
        ->set('customerName', 'عميل تجريبي')
        ->set('phone', '+201000000000')
        ->set('deliveryAreaId', $area->id)
        ->set('address', 'عنوان تجريبي ١')
        ->set('acceptPolicies', true)
        ->call('placeOrder')
        ->assertHasNoErrors()
        ->assertSet('completedOrderNumber', fn ($number) => str_starts_with($number, 'DP-'))
        ->assertSee('order-confetti');

    $order = Order::with('items')->firstOrFail();
    expect((float) $order->total)->toBe(280.0)
        ->and($order->payment_status)->toBe('unpaid')
        ->and($order->status)->toBe('pending')
        ->and($order->items->first()->product_name)->toBe('عطر تجريبي')
        ->and($order->items->first()->quantity)->toBe(2);
    $this->assertDatabaseHas('order_status_histories', ['order_id' => $order->id, 'to_status' => 'pending']);
});

test('admin pages require an administrator account', function () {
    $this->get('/admin/products')->assertRedirect('/login');

    $this->actingAs(User::factory()->create())->get('/admin/products')->assertForbidden();

    $this->actingAs(User::factory()->create(['is_admin' => true]))->get('/admin/products')->assertOk();
});

test('the admin dashboard displays reporting and full panel navigation', function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->get('/admin')
        ->assertOk()
        ->assertSee('لوحة التحكم')
        ->assertSee('الأكثر طلباً')
        ->assertSee('العروض')
        ->assertSee('سجل التدقيق');
});
