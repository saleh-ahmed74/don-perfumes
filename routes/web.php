<?php

use App\Models\Category;
use App\Models\ContentPage;
use App\Models\Order;
use App\Models\PaymentProof;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Livewire\Volt\Volt;

Volt::route('/', 'shop')->name('home');
Volt::route('/shop', 'shop')->name('shop');
Volt::route('/category/{slug}', 'shop')->name('category.show');
Route::get('/cart', fn () => redirect()->route('home', ['openCart' => 1]))->name('cart');
Volt::route('/checkout', 'checkout')->name('checkout');
Volt::route('/contact', 'contact')->name('contact');

Route::post('/locale/{locale}', function (string $locale) {
    abort_unless(in_array($locale, ['ar', 'en'], true), 404);
    session(['store_locale' => $locale]);
    if (auth()->check()) {
        auth()->user()->update(['locale' => $locale]);
    }

    return redirect()->back();
})->name('locale.switch');

Route::get('/page/{slug}', function (string $slug) {
    $page = ContentPage::query()->where('slug', $slug)->where('is_published', true)->firstOrFail();

    return view('pages.show', compact('page'));
})->name('page.show');

Route::get('/sitemap.xml', function () {
    return response()->view('sitemap', [
        'categories' => Category::active()->orderBy('sort_order')->get(['slug', 'updated_at']),
        'pages' => ContentPage::where('is_published', true)->get(['slug', 'updated_at']),
    ])->header('Content-Type', 'application/xml; charset=UTF-8');
})->middleware('throttle:30,1')->name('sitemap');

Route::get('/robots.txt', fn () => response("User-agent: *\nAllow: /\nSitemap: ".rtrim(config('app.url'), '/')."/sitemap.xml\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']))
    ->name('robots');

Route::get('/order/confirmation/{token}', function (string $token) {
    abort_unless(preg_match('/^[A-Za-z0-9]{64}$/', $token) === 1, 404);
    $order = Order::query()->where('public_token_hash', hash('sha256', $token))->with('items')->firstOrFail();

    return view('pages.confirmation', compact('order'));
})->middleware('throttle:20,1')->name('order.confirmation');

Route::get('/api/products', function () {
    return Product::published()->with(['category:id,name_ar,slug', 'variants' => fn ($query) => $query->where('is_active', true)])
        ->orderBy('sort_order')->paginate(20);
})->middleware('throttle:60,1')->name('api.products');

Route::get('/api/categories', fn () => Category::active()->orderBy('sort_order')->get(['id', 'name_ar', 'name_en', 'slug']))
    ->middleware('throttle:60,1')
    ->name('api.categories');

Route::middleware(['auth', 'admin'])->group(function (): void {
    Volt::route('/admin', 'admin.dashboard')->name('admin.dashboard');
    Volt::route('/admin/dashboard', 'admin.dashboard')->name('admin.dashboard.index');
    Volt::route('/admin/products', 'admin.products')->name('admin.products');
    Volt::route('/admin/categories', 'admin.categories')->name('admin.categories');
    Volt::route('/admin/brands', 'admin.brands')->name('admin.brands');
    Volt::route('/admin/orders', 'admin.orders')->name('admin.orders');
    Volt::route('/admin/returns', 'admin.returns')->name('admin.returns');
    Volt::route('/admin/settings', 'admin.settings')->name('admin.settings');
    Volt::route('/admin/delivery', 'admin.delivery')->name('admin.delivery');
    Volt::route('/admin/offers', 'admin.offers')->name('admin.offers');
    Volt::route('/admin/pages', 'admin.pages')->name('admin.pages');
    Volt::route('/admin/audit', 'admin.audit')->name('admin.audit');
    Route::get('/admin/orders/bulk-print', function (Request $request) {
        $ids = $request->validate(['ids' => ['required', 'array', 'min:1', 'max:20'], 'ids.*' => ['required', 'integer', 'exists:orders,id'], 'paper' => ['nullable', 'in:a4,thermal']])['ids'];
        $orders = Order::query()->with('items')->whereIn('id', $ids)->get();

        return view('admin.print-orders', ['orders' => $orders, 'paper' => $request->query('paper', 'a4')]);
    })->name('admin.orders.print');

    Route::get('/admin/orders/{number}/print', function (string $number, Request $request) {
        $paper = $request->validate(['paper' => ['nullable', 'in:a4,thermal']])['paper'] ?? 'a4';

        return view('admin.print-orders', ['orders' => collect([Order::where('number', $number)->with('items')->firstOrFail()]), 'paper' => $paper]);
    })->name('admin.order.print');

    Volt::route('/admin/orders/{number}', 'admin.order')->name('admin.order');

    Route::get('/admin/payment-proofs/{proof}', function (PaymentProof $proof) {
        $path = Storage::disk($proof->disk)->path($proof->path);
        abort_unless(is_file($path), 404);

        return response()->file($path, ['Content-Type' => $proof->mime_type, 'X-Content-Type-Options' => 'nosniff']);
    })->name('admin.payment-proof');
});

Route::middleware('auth')->group(function (): void {
    Volt::route('/account/orders', 'account.orders')->name('account.orders');
    Volt::route('/account/orders/{number}', 'account.order')->name('account.order');
});

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', 'settings/profile');

    Volt::route('settings/profile', 'settings.profile')->name('settings.profile');
    Volt::route('settings/password', 'settings.password')->name('settings.password');
    Volt::route('settings/appearance', 'settings.appearance')->name('settings.appearance');
});

require __DIR__.'/auth.php';
