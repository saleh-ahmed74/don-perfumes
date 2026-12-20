<?php

use App\Models\StoreSetting;
use App\Services\StoreSettingsService;
use App\Services\WhatsAppOrderMessageService;
use Illuminate\Support\Facades\Storage;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new class extends Component {
    use WithFileUploads;

    public string $brandName = 'Don Perfumes';
    public string $contactPhone = '';
    public string $whatsapp = '';
    public string $currency = 'ج.م';
    public string $currencyCode = 'EGP';
    public string $titleAr = '';
    public string $titleEn = '';
    public string $subtitleAr = '';
    public string $subtitleEn = '';
    public array $social = ['facebook' => '', 'instagram' => '', 'tiktok' => '', 'youtube' => '', 'linkedin' => ''];
    public array $whatsappMessages = [];
    public bool $codEnabled = true;
    public bool $instapayEnabled = false;
    public string $instapayDestination = '';
    public bool $vodafoneEnabled = false;
    public string $vodafoneNumber = '';
    public bool $proofRequired = true;
    public $logo = null;
    public $hero = null;
    public string $currentLogo = '';
    public string $currentHero = '';

    public function render(): mixed
    {
        return parent::render()->layout('layouts::store');
    }

    public function mount(): void
    {
        $values = StoreSetting::query()->pluck('value', 'key');
        $this->whatsappMessages = app(WhatsAppOrderMessageService::class)->templates();
        $this->brandName = $values['brand_name'] ?? 'Don Perfumes';
        $this->contactPhone = $values['contact_phone'] ?? '';
        $this->whatsapp = $values['whatsapp'] ?? '';
        $this->currency = $values['currency'] ?? 'ج.م';
        $this->currencyCode = $values['currency_code'] ?? 'EGP';
        $this->titleAr = $values['homepage_title_ar'] ?? '';
        $this->titleEn = $values['homepage_title_en'] ?? '';
        $this->subtitleAr = $values['homepage_subtitle_ar'] ?? '';
        $this->subtitleEn = $values['homepage_subtitle_en'] ?? '';
        foreach ($this->social as $network => $url) {
            $this->social[$network] = $values['social_'.$network] ?? '';
        }
        $this->codEnabled = ($values['cod_enabled'] ?? '1') === '1';
        $this->instapayEnabled = ($values['instapay_enabled'] ?? '0') === '1';
        $this->instapayDestination = $values['instapay_destination'] ?? '';
        $this->vodafoneEnabled = ($values['vodafone_enabled'] ?? '0') === '1';
        $this->vodafoneNumber = $values['vodafone_number'] ?? '';
        $this->proofRequired = ($values['proof_required'] ?? '1') === '1';
        $this->currentLogo = $values['logo_path'] ?? '';
        $this->currentHero = $values['hero_path'] ?? '';
    }

    public function save(): void
    {
        $data = $this->validate([
            'brandName' => ['required', 'string', 'max:120'], 'contactPhone' => ['nullable', 'string', 'max:30'],
            'whatsapp' => ['nullable', 'string', 'regex:/^[0-9+()\-\s]{8,30}$/'], 'currency' => ['required', 'string', 'max:8'],
            'currencyCode' => ['required', 'in:EGP,USD,SAR,AED,KWD'],
            'titleAr' => ['nullable', 'string', 'max:180'], 'titleEn' => ['nullable', 'string', 'max:180'],
            'subtitleAr' => ['nullable', 'string', 'max:500'], 'subtitleEn' => ['nullable', 'string', 'max:500'],
            'social.facebook' => ['nullable', 'url', 'max:255'], 'social.instagram' => ['nullable', 'url', 'max:255'],
            'social.tiktok' => ['nullable', 'url', 'max:255'], 'social.youtube' => ['nullable', 'url', 'max:255'], 'social.linkedin' => ['nullable', 'url', 'max:255'],
            'codEnabled' => ['boolean'], 'instapayEnabled' => ['boolean'], 'instapayDestination' => ['nullable', 'string', 'max:180'],
            'vodafoneEnabled' => ['boolean'], 'vodafoneNumber' => ['nullable', 'string', 'max:40'], 'proofRequired' => ['boolean'],
            'whatsappMessages' => ['required', 'array'],
            'whatsappMessages.pending' => ['required', 'string', 'max:1500'],
            'whatsappMessages.confirmed' => ['required', 'string', 'max:1500'],
            'whatsappMessages.shipped' => ['required', 'string', 'max:1500'],
            'whatsappMessages.delivered' => ['required', 'string', 'max:1500'],
            'whatsappMessages.cancelled' => ['required', 'string', 'max:1500'],
            'whatsappMessages.rejected' => ['required', 'string', 'max:1500'],
            'whatsappMessages.return_requested' => ['required', 'string', 'max:1500'],
            'whatsappMessages.returned' => ['required', 'string', 'max:1500'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'], 'hero' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ]);
        if (! $data['codEnabled'] && ! ($data['instapayEnabled'] && filled($data['instapayDestination'])) && ! ($data['vodafoneEnabled'] && filled($data['vodafoneNumber']))) {
            $this->addError('codEnabled', 'يجب تفعيل وسيلة دفع واحدة على الأقل مع بياناتها.');
            return;
        }
        if ($data['instapayEnabled'] && blank($data['instapayDestination'])) {
            $this->addError('instapayDestination', 'أدخل بيانات InstaPay قبل تفعيله.');
            return;
        }
        if ($data['vodafoneEnabled'] && blank($data['vodafoneNumber'])) {
            $this->addError('vodafoneNumber', 'أدخل رقم Vodafone Cash قبل تفعيله.');
            return;
        }

        $oldLogo = $this->currentLogo;
        $oldHero = $this->currentHero;
        $this->currentLogo = $this->logo?->storePublicly('store', 'public') ?: $this->currentLogo;
        $this->currentHero = $this->hero?->storePublicly('store', 'public') ?: $this->currentHero;
        $service = app(StoreSettingsService::class);
        $service->saveMany('identity', ['brand_name' => $data['brandName'], 'contact_phone' => $data['contactPhone'], 'whatsapp' => $data['whatsapp'], 'currency' => $data['currency'], 'currency_code' => $data['currencyCode'], 'logo_path' => $this->currentLogo], true);
        $service->saveMany('homepage', ['homepage_title_ar' => $data['titleAr'], 'homepage_title_en' => $data['titleEn'], 'homepage_subtitle_ar' => $data['subtitleAr'], 'homepage_subtitle_en' => $data['subtitleEn'], 'hero_path' => $this->currentHero], true);
        $socialSettings = [];
        foreach ($data['social'] as $network => $url) {
            $socialSettings['social_'.$network] = $url;
        }
        $service->saveMany('social', $socialSettings, true);
        $service->saveMany('payments', [
            'cod_enabled' => $data['codEnabled'], 'instapay_enabled' => $data['instapayEnabled'],
            'instapay_destination' => $data['instapayDestination'], 'vodafone_enabled' => $data['vodafoneEnabled'],
            'vodafone_number' => $data['vodafoneNumber'], 'proof_required' => $data['proofRequired'],
        ], true);
        $service->saveMany('whatsapp_messages', $data['whatsappMessages'], false);
        app(WhatsAppOrderMessageService::class)->forgetCachedTemplates();
        app(StoreSettingsService::class)->all();
        if ($oldLogo && $oldLogo !== $this->currentLogo) {
            Storage::disk('public')->delete($oldLogo);
        }
        if ($oldHero && $oldHero !== $this->currentHero) {
            Storage::disk('public')->delete($oldHero);
        }
        $this->reset(['logo', 'hero']);
        $this->dispatch('settings-saved');
        $this->dispatch('admin-notice', message: 'تم حفظ إعدادات المتجر بنجاح.');
    }
}; ?>

<div dir="rtl" class="admin-page">
    <header class="admin-header"><a wire:navigate class="brand-mark" href="{{ route('home') }}"><span class="brand-seal">D</span><span><strong>Don Perfumes</strong><small>لوحة الإدارة</small></span></a>@include('partials.admin-nav')</header>
    <main class="admin-content"><div class="admin-title"><div><span class="eyebrow">إعداد المتجر</span><h1>إعدادات المتجر</h1></div></div>
        <form wire:submit="save"><div class="settings-grid">
            <section class="admin-card"><h2>هوية المتجر</h2><p class="settings-help">تظهر هذه البيانات في واجهة المتجر ووسائل التواصل.</p><label>اسم العلامة<input wire:model="brandName">@error('brandName')<small>{{ $message }}</small>@enderror</label><label>هاتف التواصل<input wire:model="contactPhone"></label><label>واتساب<input wire:model="whatsapp" inputmode="tel">@error('whatsapp')<small>{{ $message }}</small>@enderror</label><label>رمز العملة<input wire:model="currency"></label><label>رمز العملة الدولي<select wire:model="currencyCode"><option value="EGP">EGP</option><option value="USD">USD</option><option value="SAR">SAR</option><option value="AED">AED</option><option value="KWD">KWD</option></select></label><label class="upload-label">الشعار<input type="file" wire:model="logo" accept="image/jpeg,image/png,image/webp">@if ($logo)<img class="upload-preview" src="{{ $logo->temporaryUrl() }}" alt="معاينة الشعار">@elseif ($currentLogo)<img class="upload-preview" src="{{ Storage::disk('public')->url($currentLogo) }}" alt="الشعار الحالي">@endif</label></section>
            <section class="admin-card"><h2>الصفحة الرئيسية</h2><label>العنوان بالعربية<input wire:model="titleAr"></label><label>العنوان بالإنجليزية<input wire:model="titleEn"></label><label>الوصف بالعربية<textarea wire:model="subtitleAr" rows="3"></textarea></label><label>الوصف بالإنجليزية<textarea wire:model="subtitleEn" rows="3"></textarea></label><label class="upload-label">صورة الواجهة<input type="file" wire:model="hero" accept="image/jpeg,image/png,image/webp">@if ($hero)<img class="upload-preview" src="{{ $hero->temporaryUrl() }}" alt="معاينة الواجهة">@elseif ($currentHero)<img class="upload-preview" src="{{ Storage::disk('public')->url($currentHero) }}" alt="صورة الواجهة الحالية">@endif</label></section>
            <section class="admin-card"><h2>روابط التواصل الاجتماعي</h2><p class="settings-help">المنصات التي تتركها فارغة لن تظهر للزوار.</p>@foreach ($social as $network => $url)<label>{{ ucfirst($network) }}<input type="url" wire:model="social.{{ $network }}" placeholder="https://">@error('social.'.$network)<small>{{ $message }}</small>@enderror</label>@endforeach</section>
            <section class="admin-card"><h2>الدفع عند الاستلام والتحويل</h2><label class="switch-label"><input type="checkbox" wire:model="codEnabled"> تفعيل الدفع عند الاستلام</label><label class="switch-label"><input type="checkbox" wire:model="instapayEnabled"> تفعيل InstaPay</label><label>وجهة InstaPay<input wire:model="instapayDestination">@error('instapayDestination')<small>{{ $message }}</small>@enderror</label><label class="switch-label"><input type="checkbox" wire:model="vodafoneEnabled"> تفعيل Vodafone Cash</label><label>رقم Vodafone Cash<input wire:model="vodafoneNumber" inputmode="tel">@error('vodafoneNumber')<small>{{ $message }}</small>@enderror</label><label class="switch-label"><input type="checkbox" wire:model="proofRequired"> طلب إثبات تحويل للمراجعة</label><p class="settings-help">لا تظهر الوجهة إلا عند تفعيل وسيلة الدفع. بيانات التحويل المضافة تظهر للعميل في صفحة الدفع.</p>@error('codEnabled')<small>{{ $message }}</small>@enderror</section>
            <section id="whatsapp-messages" class="admin-card whatsapp-settings-card"><h2>رسائل واتساب حسب حالة الطلب</h2><p class="settings-help">تظهر هذه الرسالة جاهزة عند الضغط على واتساب من صفحة تفاصيل الطلب. المتغيرات المتاحة: <code>{customer_name}</code>، <code>{order_number}</code>، <code>{total}</code>، <code>{status}</code>.</p>@foreach (['pending' => 'قيد الانتظار', 'confirmed' => 'مؤكد', 'shipped' => 'تم الشحن', 'delivered' => 'تم التسليم', 'cancelled' => 'ملغي', 'rejected' => 'مرفوض', 'return_requested' => 'طلب إرجاع', 'returned' => 'مرتجع'] as $status => $label)<label>{{ $label }}<textarea wire:model="whatsappMessages.{{ $status }}" rows="3" maxlength="1500"></textarea>@error('whatsappMessages.'.$status)<small>{{ $message }}</small>@enderror</label>@endforeach</section>
        </div><button class="gold-button save-settings" type="submit">حفظ الإعدادات</button></form>
    </main>
</div>
