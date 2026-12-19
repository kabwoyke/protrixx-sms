<?php

declare(strict_types=1);

namespace Database\Factories\Platform;

use App\Domain\Platform\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Organization>
 */
class OrganizationFactory extends Factory
{
    protected $model = Organization::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->randomElement(['Heshima', 'Msingi', 'Elimu Bora', 'Safari']).' Demo Group '.fake()->unique()->numerify('###');

        return ['name' => $name, 'slug' => Str::slug($name)];
    }
}
