<?php

declare(strict_types=1);

namespace Database\Factories\Settings;

use App\Domain\Settings\Models\TenantSetting;
use App\Domain\Settings\SettingCatalogue;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TenantSetting>
 */
class TenantSettingFactory extends Factory
{
    protected $model = TenantSetting::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['key' => SettingCatalogue::REQUIRE_TWO_FACTOR_FOR_ADMINS, 'value' => true];
    }
}
