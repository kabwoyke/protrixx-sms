<?php

declare(strict_types=1);

namespace Database\Factories\Platform;

use App\Domain\Platform\Models\TenancyProbe;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Create inside Tenancy::run(): tenant_id is filled from the current tenant and a mismatch throws.
 *
 * @extends Factory<TenancyProbe>
 */
class TenancyProbeFactory extends Factory
{
    protected $model = TenancyProbe::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->unique()->sentence(3),
        ];
    }
}
