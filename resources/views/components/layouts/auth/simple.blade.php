<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white antialiased dark:bg-linear-to-b dark:from-neutral-950 dark:to-neutral-900">
        <div class="bg-background flex min-h-svh flex-col items-center justify-center gap-6 p-6 md:p-10">
            <div class="flex w-full max-w-sm flex-col gap-2">
                <a href="{{ route('home') }}" class="flex flex-col items-center gap-2 font-medium" wire:navigate>
                    @php($authSettings = app(\App\Services\StoreSettingsService::class)->all())
                    @if (! empty($authSettings['logo_path']))<img class="h-12 w-12 object-contain" src="{{ asset('storage/'.$authSettings['logo_path']) }}" alt="{{ $authSettings['brand_name'] ?? 'Don Perfumes' }}">@else<span class="brand-seal">D</span>@endif
                    <span>{{ $authSettings['brand_name'] ?? 'Don Perfumes' }}</span>
                </a>
                <div class="flex flex-col gap-6">
                    {{ $slot }}
                </div>
            </div>
        </div>
        @fluxScripts
    </body>
</html>
