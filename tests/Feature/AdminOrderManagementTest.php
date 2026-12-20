<?php

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\WhatsAppOrderMessageService;
use Livewire\Volt\Volt;

test('an administrator can edit order-status WhatsApp messages and the customer link uses the matching template', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $this->actingAs($admin);

    Volt::test('admin.settings')
        ->set('whatsappMessages.shipped', 'أهلاً {customer_name}، الطلب {order_number} تم شحنه.')
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('admin-notice');

    $order = new Order([
        'number' => 'DP-TEST-4821',
        'customer_name' => 'سلمى',
        'phone' => '+201001234567',
        'status' => 'shipped',
        'total' => '140.00',
    ]);
    $url = app(WhatsAppOrderMessageService::class)->url($order);

    $this->assertDatabaseHas('store_settings', [
        'group' => 'whatsapp_messages',
        'key' => 'shipped',
        'value' => 'أهلاً {customer_name}، الطلب {order_number} تم شحنه.',
        'public' => false,
    ]);
    expect(urldecode(parse_url($url, PHP_URL_QUERY)))->toContain('أهلاً سلمى، الطلب DP-TEST-4821 تم شحنه.');
});

test('an administrator can open order details and print one order', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $order = Order::create([
        'number' => 'DP-TEST-5274',
        'customer_name' => 'علي',
        'phone' => '+201009876543',
        'area' => 'القاهرة',
        'address' => 'شارع الاختبار 12',
        'payment_method' => 'cod',
        'payment_status' => 'unpaid',
        'status' => 'pending',
        'subtotal' => 140,
        'delivery_fee' => 0,
        'total' => 140,
    ]);
    $this->actingAs($admin);

    $this->get(route('admin.order', $order->number))
        ->assertOk()
        ->assertSee('DP-TEST-5274')
        ->assertSee('طباعة الطلب')
        ->assertSee('واتساب برسالة pending');
    $this->get(route('admin.order.print', $order->number))
        ->assertOk()
        ->assertSee('DP-TEST-5274');
    $this->get(route('admin.orders.print', ['ids' => [$order->id]]))
        ->assertOk()
        ->assertSee('DP-TEST-5274');
});

test('an administrator can archive and restore a product from the catalog list', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $category = Category::create(['name_ar' => 'عطور', 'slug' => 'archive-test-category']);
    $product = Product::create([
        'category_id' => $category->id,
        'name_ar' => 'عطر للأرشفة',
        'slug' => 'archive-test-perfume',
        'status' => 'published',
    ]);
    $this->actingAs($admin);

    Volt::test('admin.products')
        ->call('toggleArchive', $product->id)
        ->assertDispatched('admin-notice')
        ->call('toggleArchive', $product->id)
        ->assertDispatched('admin-notice');

    expect($product->fresh()->status)->toBe('draft');
});

test('administrators get a direct shortcut to the admin dashboard', function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->get('/')
        ->assertOk()
        ->assertSee('الإدارة')
        ->assertSee(route('admin.dashboard'));
});
