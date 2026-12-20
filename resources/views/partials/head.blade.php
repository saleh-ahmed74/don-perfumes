@php($storeMeta = app(\App\Services\StoreSettingsService::class)->all())
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta name="description" content="{{ $storeMeta['homepage_subtitle_ar'] ?? 'Don Perfumes — عطور فاخرة' }}" />
<meta property="og:title" content="{{ $title ?? ($storeMeta['brand_name'] ?? 'Don Perfumes') }}" />
<meta property="og:description" content="{{ $storeMeta['homepage_subtitle_ar'] ?? 'Don Perfumes — عطور فاخرة' }}" />
<link rel="canonical" href="{{ request()->url() }}" />
<link rel="icon" type="image/svg+xml" href="{{ ! empty($storeMeta['logo_path']) ? asset('storage/'.$storeMeta['logo_path']) : asset('favicon.svg') }}">
<link rel="apple-touch-icon" href="{{ ! empty($storeMeta['logo_path']) ? asset('storage/'.$storeMeta['logo_path']) : asset('favicon.svg') }}">
<title>{{ $title ?? ($storeMeta['brand_name'] ?? 'Don Perfumes') }}</title>

@vite(['resources/css/app.css', 'resources/js/app.js'])
@fluxAppearance
