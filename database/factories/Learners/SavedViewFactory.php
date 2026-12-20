<?php

declare(strict_types=1);

namespace Database\Factories\Learners;

use App\Domain\Learners\Models\SavedView;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SavedView>
 */
class SavedViewFactory extends Factory
{
    protected $model = SavedView::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'context' => 'learners', 'name' => fake()->unique()->words(2, true), 'filters' => ['status' => 'active']];
    }
}
