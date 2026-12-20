<?php

use App\Models\Category;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Volt\Component;

new class extends Component {
    public ?int $categoryId = null;
    public string $name_ar = '';
    public string $name_en = '';
    public string $slug = '';
    public bool $is_active = true;
    public int $sort_order = 0;

    public function render(): mixed
    {
        return parent::render()->layout('layouts::store');
    }

    public function edit(int $id): void
    {
        $category = Category::findOrFail($id);
        $this->categoryId = $category->id;
        $this->name_ar = $category->name_ar;
        $this->name_en = $category->name_en ?? '';
        $this->slug = $category->slug;
        $this->is_active = $category->is_active;
        $this->sort_order = $category->sort_order;
    }

    public function newCategory(): void
    {
        $this->reset(['categoryId', 'name_ar', 'name_en', 'slug', 'sort_order']);
        $this->is_active = true;
    }

    public function save(): void
    {
        $data = $this->validate([
            'name_ar' => ['required', 'string', 'max:120'], 'name_en' => ['nullable', 'string', 'max:120'],
            'slug' => ['required', 'alpha_dash', 'max:120', Rule::unique('categories', 'slug')->ignore($this->categoryId)],
            'is_active' => ['boolean'], 'sort_order' => ['integer', 'min:0', 'max:10000'],
        ]);
        Category::updateOrCreate(['id' => $this->categoryId], $data);
        $this->dispatch('settings-saved');
        $this->dispatch('admin-notice', message: 'تم حفظ الفئة بنجاح.');
        $this->newCategory();
    }

    public function archive(int $id): void
    {
        $category = Category::findOrFail($id);
        if ($category->products()->exists()) {
            $category->update(['is_active' => false]);
            $this->dispatch('admin-notice', message: 'تم إيقاف الفئة وإخفاؤها من المتجر.');
            return;
        }
        $category->delete();
        $this->dispatch('admin-notice', message: 'تم حذف الفئة.');
    }
}; ?>

<div dir="rtl" class="admin-page"><header class="admin-header"><a wire:navigate class="brand-mark" href="{{ route('home') }}"><span class="brand-seal">D</span><span><strong>Don Perfumes</strong><small>لوحة الإدارة</small></span></a>@include('partials.admin-nav')</header><main class="admin-content"><div class="admin-title"><div><span class="eyebrow">إدارة التصنيف</span><h1>الفئات</h1></div></div><div class="page-editor-layout"><section class="admin-card"><h2>{{ $categoryId ? 'تعديل فئة' : 'إضافة فئة' }}</h2><form wire:submit="save" class="settings-form"><label>الاسم بالعربية<input wire:model="name_ar">@error('name_ar')<small>{{ $message }}</small>@enderror</label><label>الاسم بالإنجليزية<input wire:model="name_en"></label><label>المسار<input wire:model="slug">@error('slug')<small>{{ $message }}</small>@enderror</label><label>ترتيب العرض<input type="number" min="0" wire:model="sort_order"></label><label class="switch-label"><input type="checkbox" wire:model="is_active"> فئة نشطة</label><button class="gold-button">حفظ الفئة</button></form></section><section class="admin-card"><h2>الفئات الحالية</h2><div class="admin-table-wrap"><table><thead><tr><th>الفئة</th><th>المسار</th><th>المنتجات</th><th>الحالة</th><th></th></tr></thead><tbody>@foreach (Category::withCount('products')->orderBy('sort_order')->get() as $category)<tr><td>{{ $category->name_ar }}<small>{{ $category->name_en }}</small></td><td>{{ $category->slug }}</td><td>{{ $category->products_count }}</td><td>{{ $category->is_active ? 'نشطة' : 'مؤرشفة' }}</td><td><button class="status-toggle" wire:click="edit({{ $category->id }})">تعديل</button><button class="status-toggle" wire:click="archive({{ $category->id }})">أرشفة</button></td></tr>@endforeach</tbody></table></div></section></div></main></div>
