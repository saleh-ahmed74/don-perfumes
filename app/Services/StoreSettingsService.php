<?php

namespace App\Services;

use App\Models\StoreSetting;
use Illuminate\Support\Facades\Cache;

class StoreSettingsService
{
    public function get(string $key, mixed $default = null): mixed
    {
        return $this->all()[$key] ?? $default;
    }

    public function whatsappUrl(string $phone, string $message = ''): ?string
    {
        $number = preg_replace('/\D+/', '', $phone) ?: '';
        if ($number === '') {
            return null;
        }
        if (str_starts_with($number, '00')) {
            $number = substr($number, 2);
        } elseif (str_starts_with($number, '0')) {
            $number = '20'.substr($number, 1);
        } elseif (strlen($number) === 10 && str_starts_with($number, '1')) {
            $number = '20'.$number;
        }

        return 'https://wa.me/'.$number.($message !== '' ? '?text='.urlencode($message) : '');
    }

    /** @return array<string, string|null> */
    public function all(): array
    {
        return Cache::remember('store.settings.public', now()->addMinutes(5), fn (): array => StoreSetting::query()
            ->where('public', true)->pluck('value', 'key')->all());
    }

    public function saveMany(string $group, array $values, bool $public): void
    {
        foreach ($values as $key => $value) {
            StoreSetting::updateOrCreate(
                ['group' => $group, 'key' => $key],
                ['value' => is_bool($value) ? ($value ? '1' : '0') : ($value === null ? null : (string) $value), 'public' => $public],
            );
        }
        Cache::forget('store.settings.public');
    }
}
