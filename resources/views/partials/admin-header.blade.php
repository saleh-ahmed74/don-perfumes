@php($adminSettings = app(\App\Services\StoreSettingsService::class))
@php($adminBrandName = $adminSettings->get('brand_name') ?: 'Don Perfumes')

<header class="admin-header">
    <a wire:navigate class="admin-brand" href="{{ route('admin.dashboard') }}" aria-label="{{ $adminBrandName }} — لوحة الإدارة">
        @if ($adminSettings->get('logo_path'))
            <img class="admin-brand-logo" src="{{ asset('storage/'.$adminSettings->get('logo_path')) }}" alt="">
        @else
            <span class="admin-brand-seal" aria-hidden="true">D</span>
        @endif
        <span class="admin-brand-copy">
            <strong>{{ $adminBrandName }}</strong>
            <small>لوحة الإدارة</small>
        </span>
    </a>

    @include('partials.admin-nav')
</header>
