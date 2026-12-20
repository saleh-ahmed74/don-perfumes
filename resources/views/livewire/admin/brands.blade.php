<?php

use App\Models\Brand;
use Illuminate\Validation\Rule;
use Livewire\Volt\Component;

new class extends Component {
    public ?int $brandId = null;
    public string $name_ar = '';
    public string $name_en = '';
    public string $slug = '';
    public string $description_ar = '';
    public bool $is_active = true;
    public int $sort_order = 0;

    public function render(): mixed
    {
        return parent::render()->layout('layouts::store');
    }

    public function edit(int $id): void
    {
        $brand = Brand::findOrFail($id);
        $this->brandId = $brand->id;
        $this->name_ar = $brand->name_ar;
        $this->name_en = $brand->name_en ?? '';
        $this->slug = $brand->slug;
        $this->description_ar = $brand->description_ar ?? '';
        $this->is_active = $brand->is_active;
        $this->sort_order = $brand->sort_order;
    }

    public function save(): void
    {
        $data = $this->validate([
            'name_ar' => ['required', 'string', 'max:120'], 'name_en' => ['nullable', 'string', 'max:120'],
            'slug' => ['required', 'alpha_dash', 'max:120', Rule::unique('brands', 'slug')->ignore($this->brandId)],
            'description_ar' => ['nullable', 'string', 'max:2000'], 'is_active' => ['boolean'],
            'sort_order' => ['integer', 'min:0', 'max:10000'],
        ]);
        Brand::updateOrCreate(['id' => $this->brandId], $data);
        $this->dispatch('settings-saved');
        $this->dispatch('admin-notice', message: 'تم حفظ العلامة التجارية بنجاح.');
    }

    public function archive(int $id): void
    {
        $brand = Brand::findOrFail($id);
        if ($brand->products()->exists()) {
            $brand->update(['is_active' => false]);
        } else {
            $brand->delete();
        }
        $this->dispatch('admin-notice', message: 'تم تحديث حالة العلامة التجارية.');
    }
}; ?>

<div dir="rtl" class="admin-page"><header class="admin-header"><a wire:navigate class="brand-mark" href="{{ route('home') }}"><span class="brand-seal">D</span><span><strong>Don Perfumes</strong><small>لوحة الإدارة</small></span></a>@include('partials.admin-nav')</header><main class="admin-content"><div class="admin-title"><div><span class="eyebrow">إدارة العلامات</span><h1>العلامات التجارية</h1></div></div><div class="page-editor-layout"><section class="admin-card"><h2>{{ $brandId ? 'تعديل علامة' : 'إضافة علامة' }}</h2><form wire:submit="save" class="settings-form"><label>الاسم بالعربية<input wire:model="name_ar"></label><label>الاسم بالإنجليزية<input wire:model="name_en"></label><label>المسار<input wire:model="slug">@error('slug')<small>{{ $message }}</small>@enderror</label><label>الوصف<textarea wire:model="description_ar"></textarea></label><label>ترتيب العرض<input type="number" min="0" wire:model="sort_order"></label><label class="switch-label"><input type="checkbox" wire:model="is_active"> علامة نشطة</label><button class="gold-button">حفظ العلامة</button></form></section><section class="admin-card"><h2>العلامات الحالية</h2><div class="admin-table-wrap"><table><thead><tr><th>العلامة</th><th>المنتجات</th><th>الحالة</th><th></th></tr></thead><tbody>@foreach (Brand::withCount('products')->orderBy('sort_order')->get() as $brand)<tr><td>{{ $brand->name_ar }}<small>{{ $brand->name_en }}</small></td><td>{{ $brand->products_count }}</td><td>{{ $brand->is_active ? 'نشطة' : 'مؤرشفة' }}</td><td><button class="status-toggle" wire:click="edit({{ $brand->id }})">تعديل</button><button class="status-toggle" wire:click="archive({{ $brand->id }})">أرشفة</button></td></tr>@endforeach</tbody></table></div></section></div></main></div>
