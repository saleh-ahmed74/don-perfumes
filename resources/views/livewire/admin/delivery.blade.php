<?php

use App\Models\DeliveryArea;
use Illuminate\Support\Facades\DB;
use Livewire\Volt\Component;

new class extends Component {
    public ?int $areaId = null;
    public string $name_ar = '';
    public string $name_en = '';
    public string $fee = '';
    public string $free_delivery_threshold = '';
    public bool $is_active = true;
    public bool $is_default = false;
    public int $sort_order = 0;

    public function render(): mixed
    {
        return parent::render()->layout('layouts::store');
    }

    public function edit(int $id): void
    {
        $area = DeliveryArea::findOrFail($id);
        $this->areaId = $area->id;
        $this->name_ar = $area->name_ar;
        $this->name_en = $area->name_en ?? '';
        $this->fee = (string) $area->fee;
        $this->free_delivery_threshold = (string) ($area->free_delivery_threshold ?? '');
        $this->is_active = $area->is_active;
        $this->is_default = $area->is_default;
        $this->sort_order = $area->sort_order;
    }

    public function save(): void
    {
        $data = $this->validate([
            'name_ar' => ['required', 'string', 'max:120'], 'name_en' => ['nullable', 'string', 'max:120'],
            'fee' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'free_delivery_threshold' => ['nullable', 'numeric', 'min:0', 'max:9999999.99'],
            'is_active' => ['boolean'], 'is_default' => ['boolean'], 'sort_order' => ['integer', 'min:0', 'max:10000'],
        ]);
        DB::transaction(function () use ($data): void {
            if ($data['is_default']) {
                DeliveryArea::query()->where('id', '!=', $this->areaId)->update(['is_default' => false]);
            }
            DeliveryArea::updateOrCreate(['id' => $this->areaId], $data);
        });
        $this->dispatch('settings-saved');
        $this->dispatch('admin-notice', message: 'تم حفظ منطقة التوصيل بنجاح.');
        $this->reset(['areaId', 'name_ar', 'name_en', 'fee', 'free_delivery_threshold', 'sort_order']);
        $this->is_active = true;
        $this->is_default = false;
    }

    public function toggle(int $id): void
    {
        $area = DeliveryArea::findOrFail($id);
        $area->update(['is_active' => ! $area->is_active]);
        $this->dispatch('admin-notice', message: $area->is_active ? 'تم تفعيل منطقة التوصيل.' : 'تم إيقاف منطقة التوصيل.');
    }
}; ?>

<div dir="rtl" class="admin-page"><header class="admin-header"><a wire:navigate class="brand-mark" href="{{ route('home') }}"><span class="brand-seal">D</span><span><strong>Don Perfumes</strong><small>لوحة الإدارة</small></span></a>@include('partials.admin-nav')</header><main class="admin-content"><div class="admin-title"><div><span class="eyebrow">التوصيل</span><h1>مناطق ورسوم التوصيل</h1></div></div><div class="page-editor-layout"><section class="admin-card"><h2>{{ $areaId ? 'تعديل منطقة' : 'إضافة منطقة توصيل' }}</h2><p class="settings-help">أدخل الرسوم الفعلية قبل فتح الطلبات. لا توجد رسوم افتراضية مفترضة.</p><form wire:submit="save" class="settings-form"><label>اسم المنطقة بالعربية<input wire:model="name_ar">@error('name_ar')<small>{{ $message }}</small>@enderror</label><label>اسم المنطقة بالإنجليزية<input wire:model="name_en"></label><label>رسوم التوصيل<input type="number" min="0" step="0.01" wire:model="fee">@error('fee')<small>{{ $message }}</small>@enderror</label><label>حد التوصيل المجاني (اختياري)<input type="number" min="0" step="0.01" wire:model="free_delivery_threshold"></label><label>ترتيب العرض<input type="number" min="0" wire:model="sort_order"></label><label class="switch-label"><input type="checkbox" wire:model="is_active"> منطقة نشطة</label><label class="switch-label"><input type="checkbox" wire:model="is_default"> المنطقة الافتراضية</label><button class="gold-button">حفظ المنطقة</button></form></section><section class="admin-card"><h2>المناطق الحالية</h2><div class="admin-table-wrap"><table><thead><tr><th>المنطقة</th><th>الرسوم</th><th>التوصيل المجاني</th><th>الحالة</th><th></th></tr></thead><tbody>@forelse (DeliveryArea::orderBy('sort_order')->get() as $area)<tr><td>{{ $area->name_ar }} @if ($area->is_default)<small>افتراضية</small>@endif</td><td>{{ number_format((float) $area->fee, 2) }} ج.م</td><td>{{ $area->free_delivery_threshold ? number_format((float) $area->free_delivery_threshold, 2).' ج.م' : '—' }}</td><td>{{ $area->is_active ? 'نشطة' : 'متوقفة' }}</td><td><button class="status-toggle" wire:click="edit({{ $area->id }})">تعديل</button><button class="status-toggle" wire:click="toggle({{ $area->id }})">{{ $area->is_active ? 'إيقاف' : 'تفعيل' }}</button></td></tr>@empty<tr><td colspan="5">لم تتم إضافة مناطق توصيل بعد.</td></tr>@endforelse</tbody></table></div></section></div></main></div>
