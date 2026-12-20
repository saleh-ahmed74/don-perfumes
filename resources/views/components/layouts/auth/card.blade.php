<!DOCTYPE html>
@php($storeSettings = app(\App\Services\StoreSettingsService::class)->all())
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-neutral-100 antialiased dark:bg-linear-to-b dark:from-neutral-950 dark:to-neutral-900">
        <div class="bg-muted flex min-h-svh flex-col items-center justify-center gap-6 p-6 md:p-10">
            <div class="flex w-full max-w-md flex-col gap-6">
                <a href="{{ route('home') }}" class="brand-mark auth-brand" wire:navigate>
                    @if (! empty($storeSettings['logo_path']))
                        <img class="store-logo" src="{{ asset('storage/'.$storeSettings['logo_path']) }}" alt="{{ $storeSettings['brand_name'] ?? 'Don Perfumes' }}">
                    @else
                        <span class="brand-seal">D</span>
                    @endif
                    <span><strong>{{ $storeSettings['brand_name'] ?? 'Don Perfumes' }}</strong><small>{{ app()->getLocale() === 'en' ? 'Fine Fragrances' : 'عطور فاخرة' }}</small></span>
                </a>

                <div class="flex flex-col gap-6">
                    <div class="rounded-xl border bg-white dark:bg-stone-950 dark:border-stone-800 text-stone-800 shadow-xs">
                        <div class="px-10 py-8">{{ $slot }}</div>
                    </div>
                </div>
            </div>
        </div>
        @fluxScripts
    </body>
</html>
