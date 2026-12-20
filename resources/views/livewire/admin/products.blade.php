<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new class extends Component {
    use WithFileUploads;

    public ?int $editingProductId = null;
    public string $name_ar = '';
    public string $name_en = '';
    public string $short_description_ar = '';
    public string $short_description_en = '';
    public string $description_ar = '';
    public string $description_en = '';
    public string $brand = '';
    public ?int $brand_id = null;
    public string $audience = '';
    public ?int $category_id = null;
    public string $status = 'draft';
    public array $variants = [];
    public array $galleryFiles = [];
    public string $galleryAlt = '';
    public $photo = null;
    public string $currentPhoto = '';

    public function render(): mixed
    {
        return parent::render()->layout('layouts::store');
    }

    public function mount(): void
    {
        $this->addVariantRow();
    }

    public function addVariantRow(): void
    {
        $this->variants[] = ['id' => null, 'label_ar' => '', 'label_en' => '', 'volume_ml' => '', 'format' => '', 'sku' => '', 'price' => '', 'compare_at_price' => '', 'is_active' => true];
    }

    public function removeVariantRow(int $index): void
    {
        if (count($this->variants) > 1) {
            unset($this->variants[$index]);
            $this->variants = array_values($this->variants);
        }
    }

    public function editProduct(int $productId): void
    {
        $product = Product::with(['variants', 'images'])->findOrFail($productId);
        $this->editingProductId = $product->id;
        $this->name_ar = $product->name_ar;
        $this->name_en = $product->name_en ?? '';
        $this->short_description_ar = $product->short_description_ar ?? '';
        $this->short_description_en = $product->short_description_en ?? '';
        $this->description_ar = $product->description_ar ?? '';
        $this->description_en = $product->description_en ?? '';
        $this->brand = $product->brand ?? '';
        $this->brand_id = $product->brand_id;
        $this->audience = $product->audience ?? '';
        $this->category_id = $product->category_id;
        $this->status = $product->status;
        $this->currentPhoto = $product->image_path ?? '';
        $this->variants = $product->variants->map(fn ($variant) => [
            'id' => $variant->id, 'label_ar' => $variant->label_ar, 'label_en' => $variant->label_en ?? '', 'volume_ml' => $variant->volume_ml,
            'format' => $variant->format ?? '', 'sku' => $variant->sku ?? '', 'price' => $variant->price,
            'compare_at_price' => $variant->compare_at_price ?? '', 'is_active' => $variant->is_active,
        ])->all();
        if ($this->variants === []) {
            $this->addVariantRow();
        }
    }

    public function newProduct(): void
    {
        $this->reset(['editingProductId', 'name_ar', 'name_en', 'short_description_ar', 'short_description_en', 'description_ar', 'description_en', 'brand', 'brand_id', 'audience', 'category_id', 'photo', 'currentPhoto', 'galleryFiles', 'galleryAlt']);
        $this->status = 'draft';
        $this->variants = [];
        $this->addVariantRow();
    }

    public function saveProduct(): void
    {
        $data = $this->validate([
            'name_ar' => ['required', 'string', 'max:180'], 'name_en' => ['nullable', 'string', 'max:180'],
            'short_description_ar' => ['nullable', 'string', 'max:500'], 'short_description_en' => ['nullable', 'string', 'max:500'],
            'description_ar' => ['nullable', 'string', 'max:10000'], 'description_en' => ['nullable', 'string', 'max:10000'],
            'brand' => ['nullable', 'string', 'max:120'], 'brand_id' => ['nullable', 'exists:brands,id'],
            'audience' => ['nullable', 'in:men,women,unisex'], 'category_id' => ['nullable', 'exists:categories,id'],
            'status' => ['required', 'in:draft,published,archived'],
            'variants' => ['required', 'array', 'min:1'], 'variants.*.id' => ['nullable', 'integer'],
            'variants.*.label_ar' => ['required', 'string', 'max:120'], 'variants.*.label_en' => ['nullable', 'string', 'max:120'],
            'variants.*.volume_ml' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'variants.*.format' => ['nullable', 'string', 'max:80'], 'variants.*.sku' => ['nullable', 'string', 'max:80'],
            'variants.*.price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'variants.*.compare_at_price' => ['nullable', 'numeric', 'gt:variants.*.price', 'max:99999999.99'],
            'variants.*.is_active' => ['boolean'], 'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:min_width=300,min_height=300'],
            'galleryFiles' => ['array', 'max:8'], 'galleryFiles.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:min_width=300,min_height=300'],
            'galleryAlt' => ['nullable', 'string', 'max:180'],
        ]);
        if ($data['status'] === 'published' && collect($data['variants'])->every(fn ($variant) => ! $variant['is_active'])) {
            $this->addError('variants', 'يتطلب النشر متغيراً واحداً نشطاً على الأقل.');
            return;
        }
        if (collect($data['variants'])->pluck('sku')->filter()->duplicates()->isNotEmpty()) {
            $this->addError('variants', 'رمز SKU يجب أن يكون مختلفاً لكل متغير.');
            return;
        }

        $oldPhoto = $this->currentPhoto;
        $photoPath = $this->photo?->storePublicly('products', 'public') ?: $oldPhoto;
        $galleryPaths = [];
        try {
            foreach ($this->galleryFiles as $file) {
                $galleryPaths[] = $file->storePublicly('products/gallery', 'public');
            }
            DB::transaction(function () use ($data, $photoPath, $galleryPaths): void {
                $product = Product::updateOrCreate(['id' => $this->editingProductId], [
                    'category_id' => $data['category_id'], 'brand_id' => $data['brand_id'],
                    'name_ar' => $data['name_ar'], 'name_en' => $data['name_en'] ?: null,
                    'slug' => $this->editingProductId ? $this->editSlug($this->editingProductId) : Str::slug($data['name_en'] ?: 'perfume').'-'.Str::lower(Str::random(6)),
                    'short_description_ar' => $data['short_description_ar'] ?: null, 'short_description_en' => $data['short_description_en'] ?: null,
                    'description_ar' => $data['description_ar'] ?: null, 'description_en' => $data['description_en'] ?: null,
                    'brand' => $data['brand'] ?: null, 'audience' => $data['audience'] ?: null,
                    'image_path' => $photoPath, 'image_alt_ar' => $data['name_ar'], 'status' => $data['status'],
                ]);
                $submittedIds = [];
                foreach ($data['variants'] as $position => $variantData) {
                    $variant = $variantData['id'] ? $product->variants()->findOrFail($variantData['id']) : $product->variants()->make();
                    $variant->fill([
                        'label_ar' => $variantData['label_ar'], 'label_en' => $variantData['label_en'] ?: null,
                        'volume_ml' => $variantData['volume_ml'] ?: null,
                        'format' => $variantData['format'] ?: null, 'sku' => $variantData['sku'] ?: null,
                        'price' => $variantData['price'], 'compare_at_price' => $variantData['compare_at_price'] ?: null,
                        'is_active' => $variantData['is_active'], 'sort_order' => $position,
                    ])->save();
                    $submittedIds[] = $variant->id;
                }
                $product->variants()->whereNotIn('id', $submittedIds)->update(['is_active' => false]);
                foreach ($galleryPaths as $index => $path) {
                    ProductImage::create(['product_id' => $product->id, 'path' => $path, 'alt_ar' => $this->galleryAlt ?: $data['name_ar'], 'sort_order' => $product->images()->count() + $index]);
                }
            });
        } catch (Throwable $exception) {
            if ($photoPath && $photoPath !== $oldPhoto) {
                Storage::disk('public')->delete($photoPath);
            }
            Storage::disk('public')->delete($galleryPaths);
            throw $exception;
        }
        if ($oldPhoto && $photoPath !== $oldPhoto) {
            Storage::disk('public')->delete($oldPhoto);
        }
        $this->newProduct();
        $this->dispatch('admin-notice', message: 'تم حفظ المنتج بنجاح.');
    }

    public function toggleArchive(int $productId): void
    {
        $product = Product::findOrFail($productId);
        $archiving = $product->status !== 'archived';
        $product->update(['status' => $archiving ? 'archived' : 'draft']);

        $this->dispatch('admin-notice', message: $archiving ? 'تمت أرشفة المنتج.' : 'تم إلغاء أرشفة المنتج وإعادته كمسودة.');
    }

    private function editSlug(int $id): string
    {
        return Product::whereKey($id)->value('slug');
    }

    public function removeImage(int $imageId): void
    {
        $image = ProductImage::where('product_id', $this->editingProductId)->findOrFail($imageId);
        Storage::disk('public')->delete($image->path);
        $image->delete();
        $this->dispatch('admin-notice', message: 'تم حذف صورة المنتج.');
    }

    public function reorderImage(int $imageId, int $direction): void
    {
        $images = ProductImage::where('product_id', $this->editingProductId)->orderBy('sort_order')->get();
        $index = $images->search(fn ($image) => $image->id === $imageId);
        $target = $index + ($direction < 0 ? -1 : 1);
        if ($index === false || ! $images->has($target)) {
            return;
        }
        $images[$index]->update(['sort_order' => $target]);
        $images[$target]->update(['sort_order' => $index]);
        $this->dispatch('admin-notice', message: 'تم تحديث ترتيب صور المنتج.');
    }
}; ?>

<div dir="rtl" class="admin-page"><header class="admin-header"><a wire:navigate class="brand-mark" href="{{ route('admin.dashboard') }}"><span class="brand-seal">D</span><span><strong>Don Perfumes</strong><small>لوحة الإدارة</small></span></a>@include('partials.admin-nav')</header><main class="admin-content"><div class="admin-title"><div><span class="eyebrow">إدارة الكتالوج</span><h1>المنتجات</h1></div><span>{{ Product::count() }} منتج</span></div>
    <section class="admin-card"><div class="section-header"><h2>{{ $editingProductId ? 'تعديل المنتج' : 'إضافة منتج' }}</h2><button class="status-toggle" wire:click="newProduct">منتج جديد</button></div><form wire:submit="saveProduct" class="admin-product-form">
        <label>الاسم بالعربية<input wire:model="name_ar">@error('name_ar')<small>{{ $message }}</small>@enderror</label><label>الاسم بالإنجليزية<input wire:model="name_en"></label><label>الفئة<select wire:model="category_id"><option value="">بدون فئة</option>@foreach (Category::active()->orderBy('sort_order')->get() as $category)<option value="{{ $category->id }}">{{ $category->name_ar }}</option>@endforeach</select></label>
        <label>العلامة التجارية<select wire:model="brand_id"><option value="">غير محددة</option>@foreach (Brand::active()->orderBy('sort_order')->get() as $brand)<option value="{{ $brand->id }}">{{ $brand->name_ar }}</option>@endforeach</select></label><label>اسم العلامة (اختياري)<input wire:model="brand"></label><label>الجمهور<select wire:model="audience"><option value="">غير محدد</option><option value="men">رجالي</option><option value="women">نسائي</option><option value="unisex">للجنسين</option></select></label>
        <label>وصف البطاقة بالعربية<input wire:model="short_description_ar"></label><label>وصف البطاقة بالإنجليزية<input wire:model="short_description_en"></label><label class="wide-field">الوصف الكامل بالعربية<textarea wire:model="description_ar" rows="3"></textarea></label><label class="wide-field">الوصف الكامل بالإنجليزية<textarea wire:model="description_en" rows="3"></textarea></label><label>حالة النشر<select wire:model="status"><option value="draft">مسودة</option><option value="published">منشور</option><option value="archived">مؤرشف</option></select></label><label class="upload-label">الصورة الرئيسية<input type="file" accept="image/jpeg,image/png,image/webp" wire:model="photo">@if ($photo)<img class="upload-preview" src="{{ $photo->temporaryUrl() }}" alt="معاينة المنتج">@elseif ($currentPhoto)<img class="upload-preview" src="{{ Storage::disk('public')->url($currentPhoto) }}" alt="الصورة الحالية">@endif</label>
        <div class="wide-field variant-editor"><div class="section-header"><h3>الأحجام والأنواع</h3><button type="button" class="status-toggle" wire:click="addVariantRow">＋ إضافة متغير</button></div>@foreach ($variants as $index => $variant)<div class="variant-row"><label>التسمية بالعربية<input wire:model="variants.{{ $index }}.label_ar" placeholder="6 مل"></label><label>التسمية بالإنجليزية<input wire:model="variants.{{ $index }}.label_en"></label><label>الحجم بالملليلتر<input type="number" min="1" wire:model="variants.{{ $index }}.volume_ml"></label><label>التركيز / النوع<input wire:model="variants.{{ $index }}.format" placeholder="زيت عطري"></label><label>السعر<input type="number" min="0" step="0.01" wire:model="variants.{{ $index }}.price"></label><label>السعر قبل الخصم<input type="number" min="0" step="0.01" wire:model="variants.{{ $index }}.compare_at_price"></label><label>SKU<input wire:model="variants.{{ $index }}.sku"></label><label class="switch-label"><input type="checkbox" wire:model="variants.{{ $index }}.is_active"> نشط</label>@if (count($variants) > 1)<button type="button" class="danger-button" wire:click="removeVariantRow({{ $index }})">إزالة</button>@endif</div>@endforeach @error('variants')<small>{{ $message }}</small>@enderror</div>
        @if ($editingProductId)<div class="wide-field"><h3>صور المعرض الحالية</h3><div class="gallery-admin">@foreach (ProductImage::where('product_id', $editingProductId)->orderBy('sort_order')->get() as $image)<div><img src="{{ Storage::disk('public')->url($image->path) }}" alt="{{ $image->alt_ar }}"><button type="button" wire:click="reorderImage({{ $image->id }}, -1)">↑</button><button type="button" wire:click="reorderImage({{ $image->id }}, 1)">↓</button><button type="button" class="danger-button" wire:click="removeImage({{ $image->id }})">حذف</button></div>@endforeach</div></div>@endif
        <label class="upload-label">إضافة صور للمعرض<input type="file" multiple accept="image/jpeg,image/png,image/webp" wire:model="galleryFiles">@error('galleryFiles.*')<small>{{ $message }}</small>@enderror</label><label>نص بديل للصور<input wire:model="galleryAlt"></label>
        <button class="gold-button wide-field" type="submit">{{ $editingProductId ? 'حفظ التعديلات' : 'حفظ المنتج' }}</button>
    </form></section>
    <section class="admin-card"><h2>قائمة المنتجات</h2><div class="admin-table-wrap"><table><thead><tr><th>المنتج</th><th>الفئة والعلامة</th><th>السعر</th><th>الحالة</th><th>الإجراءات</th></tr></thead><tbody>@forelse (Product::with(['category', 'brandRelation', 'variants'])->latest()->paginate(25) as $product)<tr><td><strong>{{ $product->name_ar }}</strong><small>{{ $product->name_en }}</small></td><td>{{ $product->category?->name_ar ?: '—' }} · {{ $product->brandRelation?->name_ar ?: ($product->brand ?: '—') }}</td><td>{{ number_format((float) $product->variants->where('is_active', true)->min('price'), 2) }}–{{ number_format((float) $product->variants->where('is_active', true)->max('price'), 2) }} ج.م</td><td>{{ ['published' => 'منشور', 'draft' => 'مسودة', 'archived' => 'مؤرشف'][$product->status] }}</td><td class="admin-actions"><button class="status-toggle" wire:click="editProduct({{ $product->id }})">تعديل</button><button class="{{ $product->status === 'archived' ? 'status-toggle' : 'danger-button' }}" wire:click="toggleArchive({{ $product->id }})" wire:confirm="{{ $product->status === 'archived' ? 'إلغاء أرشفة المنتج وإعادته كمسودة؟' : 'أرشفة المنتج وإخفاؤه من المتجر؟' }}">{{ $product->status === 'archived' ? 'إلغاء الأرشفة' : 'أرشفة المنتج' }}</button></td></tr>@empty<tr><td colspan="5">لا توجد منتجات.</td></tr>@endforelse</tbody></table></div></section></main></div>
