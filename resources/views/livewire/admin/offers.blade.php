<?php

use App\Models\Category;
use App\Models\Offer;
use App\Models\Product;
use Livewire\Volt\Component;

new class extends Component {
    public string $name = '';
    public string $type = 'percentage';
    public ?int $product_id = null;
    public ?int $category_id = null;
    public int $minimum_quantity = 1;
    public string $value = '';
    public string $starts_at = '';
    public string $ends_at = '';

    public function render(): mixed
    {
        return parent::render()->layout('layouts::store');
    }

    public function save(): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:120'], 'type' => ['required', 'in:percentage,fixed,bundle,free_delivery'],
            'product_id' => ['nullable', 'exists:products,id'], 'category_id' => ['nullable', 'exists:categories,id'],
            'minimum_quantity' => ['required', 'integer', 'min:1', 'max:20'],
            'value' => ['required_unless:type,free_delivery', 'nullable', 'numeric', 'min:0', 'max:100000'],
            'starts_at' => ['nullable', 'date'], 'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);
        if ($data['type'] === 'percentage' && (float) ($data['value'] ?? 0) > 100) {
            $this->addError('value', 'الحد الأقصى للخصم النسبي 100%.');
            return;
        }
        Offer::create([...$data, 'is_active' => true]);
        $this->reset(['name', 'value', 'product_id', 'category_id', 'starts_at', 'ends_at']);
        $this->minimum_quantity = 1;
        $this->dispatch('settings-saved');
        $this->dispatch('admin-notice', message: 'تم حفظ العرض بنجاح.');
    }

    public function toggle(int $id): void
    {
        $offer = Offer::findOrFail($id);
        $offer->update(['is_active' => ! $offer->is_active]);
        $this->dispatch('admin-notice', message: $offer->is_active ? 'تم تفعيل العرض.' : 'تم إيقاف العرض.');
    }
}; ?>

<div dir="rtl" class="admin-page"><header class="admin-header"><a wire:navigate class="brand-mark" href="{{ route('home') }}"><span class="brand-seal">D</span><span><strong>Don Perfumes</strong><small>لوحة الإدارة</small></span></a>@include('partials.admin-nav')</header><main class="admin-content"><div class="admin-title"><div><span class="eyebrow">العروض</span><h1>العروض والخصومات</h1></div></div><div class="page-editor-layout"><section class="admin-card"><h2>إضافة عرض</h2><form wire:submit="save" class="settings-form"><label>اسم العرض<input wire:model="name"></label><label>نوع العرض<select wire:model="type"><option value="percentage">خصم نسبة</option><option value="fixed">خصم مبلغ</option><option value="bundle">عرض كمية</option><option value="free_delivery">توصيل مجاني</option></select></label><label>منتج محدد (اختياري)<select wire:model="product_id"><option value="">كل المنتجات</option>@foreach (Product::published()->get() as $product)<option value="{{ $product->id }}">{{ $product->name_ar }}</option>@endforeach</select></label><label>فئة محددة (اختياري)<select wire:model="category_id"><option value="">كل الفئات</option>@foreach (Category::active()->get() as $category)<option value="{{ $category->id }}">{{ $category->name_ar }}</option>@endforeach</select></label><label>الحد الأدنى للكمية<input type="number" min="1" max="20" wire:model="minimum_quantity"></label><label>قيمة الخصم (ج.م أو %)<input type="number" min="0" step="0.01" wire:model="value"></label><label>بداية العرض<input type="datetime-local" wire:model="starts_at"></label><label>نهاية العرض<input type="datetime-local" wire:model="ends_at"></label><button class="gold-button">حفظ العرض</button></form></section><section class="admin-card"><h2>العروض الحالية</h2><div class="admin-table-wrap"><table><thead><tr><th>العرض</th><th>النطاق</th><th>الخصم</th><th>الفترة</th><th>الحالة</th><th></th></tr></thead><tbody>@forelse (Offer::with(['product', 'category'])->latest()->get() as $offer)<tr><td>{{ $offer->name }}<small>من {{ $offer->minimum_quantity }} قطعة</small></td><td>{{ $offer->product?->name_ar ?: $offer->category?->name_ar ?: 'كل الكتالوج' }}</td><td>{{ $offer->type === 'free_delivery' ? 'توصيل مجاني' : $offer->value.($offer->type === 'percentage' ? '%' : ' ج.م') }}</td><td><small>{{ $offer->starts_at?->format('Y-m-d') ?: 'فوري' }} — {{ $offer->ends_at?->format('Y-m-d') ?: 'بدون نهاية' }}</small></td><td>{{ $offer->is_active ? 'نشط' : 'متوقف' }}</td><td><button class="status-toggle" wire:click="toggle({{ $offer->id }})">{{ $offer->is_active ? 'إيقاف' : 'تفعيل' }}</button></td></tr>@empty<tr><td colspan="6">لا توجد عروض.</td></tr>@endforelse</tbody></table></div></section></div></main></div>
