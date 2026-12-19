<?php

declare(strict_types=1);

namespace App\Domain\Settings;

use App\Domain\Settings\Models\TenantSetting;
use App\Support\Tenancy\Tenancy;
use Illuminate\Support\Facades\Cache;

/**
 * Reads the current school's settings, falling back to each setting's default. The school's
 * values are cached under a school-prefixed key and dropped whenever one is saved.
 */
final class TenantSettings
{
    private const TTL_SECONDS = 3600;

    public function get(string $key): bool|int|string
    {
        $definition = SettingCatalogue::find($key);

        return array_key_exists($key, $this->stored()) ? $definition->cast($this->stored()[$key]) : $definition->default;
    }

    public function bool(string $key): bool
    {
        return (bool) $this->get($key);
    }

    /**
     * Every setting with its effective value.
     *
     * @return array<string, bool|int|string>
     */
    public function all(): array
    {
        $values = [];
        foreach (array_keys(SettingCatalogue::all()) as $key) {
            $values[$key] = $this->get($key);
        }

        return $values;
    }

    public function forget(): void
    {
        Cache::forget(Tenancy::cacheKey('settings'));
    }

    /**
     * @return array<string, mixed>
     */
    private function stored(): array
    {
        /** @var array<string, mixed> */
        return Cache::remember(Tenancy::cacheKey('settings'), self::TTL_SECONDS, fn (): array => TenantSetting::query()->pluck('value', 'key')->all());
    }
}
