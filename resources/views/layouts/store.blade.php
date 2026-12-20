<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    <head>
        @include('partials.head', ['title' => $title ?? 'Don Perfumes | عطور فاخرة'])
    </head>
    <body x-data x-on:locale-changed.window="document.documentElement.lang = $event.detail.locale; document.documentElement.dir = $event.detail.locale === 'ar' ? 'rtl' : 'ltr'">
        {{ $slot }}
        @if (request()->is('admin*'))
            <div class="admin-notice-stack" x-data="{ notices: [], push(message) { const id = Date.now() + Math.random(); this.notices.push({ id, message }); setTimeout(() => this.notices = this.notices.filter(notice => notice.id !== id), 5000); } }" x-on:admin-notice.window="push($event.detail.message)" aria-live="polite" aria-atomic="false">
                <template x-for="notice in notices" :key="notice.id">
                    <div class="admin-notice" x-transition>
                        <span class="admin-notice-icon" aria-hidden="true">✓</span>
                        <span x-text="notice.message"></span>
                        <button type="button" x-on:click="notices = notices.filter(item => item.id !== notice.id)" aria-label="إغلاق">×</button>
                    </div>
                </template>
            </div>
        @endif
        @php($contactSettings = app(\App\Services\StoreSettingsService::class))
        @php($whatsappNumber = $contactSettings->get('whatsapp') ?: $contactSettings->get('contact_phone'))
        @if (! request()->is('admin*'))
            <a class="floating-whatsapp" href="{{ filled($whatsappNumber) ? $contactSettings->whatsappUrl($whatsappNumber) : route('contact') }}" @if (filled($whatsappNumber)) target="_blank" rel="noopener noreferrer" @endif aria-label="تواصل معنا عبر واتساب" title="تواصل معنا عبر واتساب">
                <svg viewBox="0 0 32 32" aria-hidden="true"><path d="M16 3.2A12.6 12.6 0 0 0 5.1 22.1L3.4 28.8l6.9-1.8A12.6 12.6 0 1 0 16 3.2Zm0 22.9a10.2 10.2 0 0 1-5.2-1.4l-.4-.2-4.1 1.1 1.1-4-.3-.4A10.2 10.2 0 1 1 16 26.1Zm5.6-7.6c-.3-.2-1.9-.9-2.2-1s-.5-.2-.7.2-.8 1-1 1.2-.4.2-.7.1a8.3 8.3 0 0 1-2.5-1.5 9.2 9.2 0 0 1-1.7-2.1c-.2-.3 0-.5.1-.7l.5-.5.3-.6a.6.6 0 0 0 0-.6c-.1-.2-.7-1.8-1-2.4-.2-.6-.5-.5-.7-.5h-.6a1.2 1.2 0 0 0-.9.4 3.8 3.8 0 0 0-1.2 2.8 6.6 6.6 0 0 0 1.4 3.5 15 15 0 0 0 5.8 5.1c.8.3 1.4.5 1.9.6.8.2 1.5.2 2.1.1.6-.1 1.9-.8 2.1-1.5s.3-1.4.2-1.5-.3-.2-.6-.4Z"/></svg>
            </a>
        @endif
        @fluxScripts
    </body>
</html>
