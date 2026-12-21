<?php

declare(strict_types=1);

namespace Database\Factories\Assessment;

use App\Domain\Assessment\Models\LearnerRating;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Learners\Models\Learner;
use App\Domain\School\Models\Term;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LearnerRating>
 */
class LearnerRatingFactory extends Factory
{
    protected $model = LearnerRating::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['learner_id' => Learner::factory(), 'term_id' => Term::factory(), 'class_group_id' => ClassGroup::factory(), 'item_code' => 'stub-value-a', 'area' => 'value', 'rating' => 'ME', 'framework_version' => 'stub-1'];
    }
}
