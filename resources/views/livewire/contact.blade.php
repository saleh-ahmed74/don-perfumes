<?php

use App\Services\StoreSettingsService;
use Livewire\Volt\Component;

new class extends Component {
    public function render(): mixed
    {
        return parent::render()->layout('layouts::store', ['title' => app()->getLocale() === 'en' ? 'Contact | Don Perfumes' : 'تواصل معنا | Don Perfumes']);
    }

    public function switchLocale(string $locale): void
    {
        abort_unless(in_array($locale, ['ar', 'en'], true), 404);
        session(['store_locale' => $locale]);
        auth()->user()?->update(['locale' => $locale]);
        app()->setLocale($locale);
        $this->dispatch('locale-changed', locale: $locale);
    }
}; ?>

@php($english = app()->getLocale() === 'en')
@php($settings = app(StoreSettingsService::class))
@php($whatsapp = $settings->get('whatsapp') ?: $settings->get('contact_phone'))
<div dir="{{ $english ? 'ltr' : 'rtl' }}" class="store-shell">
    <header class="store-header contact-header">
        <a wire:navigate class="brand-mark" href="{{ route('home') }}">@if ($settings->get('logo_path'))<img class="store-logo" src="{{ asset('storage/'.$settings->get('logo_path')) }}" alt="{{ $settings->get('brand_name', 'Don Perfumes') }}">@else<span class="brand-seal">D</span>@endif<span><strong>{{ $settings->get('brand_name', 'Don Perfumes') }}</strong><small>{{ $english ? 'Fine Fragrances' : 'عطور فاخرة' }}</small></span></a>
        <nav class="main-nav"><a wire:navigate href="{{ route('home') }}">{{ $english ? 'Home' : 'الرئيسية' }}</a><a wire:navigate href="{{ route('home') }}#products">{{ $english ? 'Products' : 'المنتجات' }}</a><a wire:navigate href="{{ route('contact') }}">{{ $english ? 'Contact' : 'تواصل معنا' }}</a>@auth @if (auth()->user()->is_admin)<a wire:navigate class="admin-shortcut" href="{{ route('admin.dashboard') }}">{{ $english ? 'Admin' : 'الإدارة' }}</a>@endif @endauth</nav>
        <button class="locale-toggle" type="button" wire:click="switchLocale('{{ $english ? 'ar' : 'en' }}')">{{ $english ? 'العربية' : 'English' }}</button>
    </header>
    <main class="contact-page">
        <section class="contact-card"><span class="eyebrow">{{ $english ? 'We are here to help' : 'نسعد بخدمتكم' }}</span><h1>{{ $english ? 'Contact us' : 'تواصل معنا' }}</h1><p>{{ $english ? 'For product, order, or delivery questions, contact Don Perfumes directly.' : 'للاستفسار عن المنتجات أو الطلبات والتوصيل، تواصل مع دون بيرفيومز مباشرة.' }}</p>
            @if (filled($settings->get('contact_phone')))<a class="contact-method" href="tel:{{ preg_replace('/[^0-9+]/', '', $settings->get('contact_phone')) }}"><span aria-hidden="true">☎</span><span><small>{{ $english ? 'Call us' : 'اتصل بنا' }}</small><strong dir="ltr">{{ $settings->get('contact_phone') }}</strong></span></a>@endif
            @if (filled($whatsapp))<a class="contact-method whatsapp-method" href="{{ $settings->whatsappUrl($whatsapp) }}" target="_blank" rel="noopener noreferrer"><span aria-hidden="true">◉</span><span><small>{{ $english ? 'WhatsApp' : 'واتساب' }}</small><strong>{{ $english ? 'Message us' : 'راسلنا مباشرة' }}</strong></span></a>@endif
            @if (! filled($settings->get('contact_phone')) && ! filled($whatsapp))<p class="contact-empty">{{ $english ? 'Contact details will be available soon.' : 'سيتم إضافة بيانات التواصل قريباً.' }}</p>@endif
        </section>
    </main>
</div>
