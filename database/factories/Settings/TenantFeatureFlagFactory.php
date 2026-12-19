<?php

declare(strict_types=1);

namespace Database\Factories\Settings;

use App\Domain\Settings\Features;
use App\Domain\Settings\Models\TenantFeatureFlag;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TenantFeatureFlag>
 */
class TenantFeatureFlagFactory extends Factory
{
    protected $model = TenantFeatureFlag::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['flag' => Features::PARENT_PORTAL, 'enabled' => true];
    }
}
