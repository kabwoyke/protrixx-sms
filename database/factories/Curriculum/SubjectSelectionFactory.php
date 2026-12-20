<?php

declare(strict_types=1);

namespace Database\Factories\Curriculum;

use App\Domain\Curriculum\Models\SubjectSelection;
use App\Domain\Learners\Models\Learner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubjectSelection>
 */
class SubjectSelectionFactory extends Factory
{
    protected $model = SubjectSelection::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['learner_id' => Learner::factory(), 'band' => 'senior', 'chosen_on' => '2030-01-06'];
    }
}
