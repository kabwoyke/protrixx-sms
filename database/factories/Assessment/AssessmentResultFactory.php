<?php

declare(strict_types=1);

namespace Database\Factories\Assessment;

use App\Domain\Assessment\Models\Assessment;
use App\Domain\Assessment\Models\AssessmentResult;
use App\Domain\Learners\Models\Learner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssessmentResult>
 */
class AssessmentResultFactory extends Factory
{
    protected $model = AssessmentResult::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['assessment_id' => Assessment::factory(), 'learner_id' => Learner::factory(), 'level' => 'LOW', 'points' => '1', 'revision' => 1];
    }
}
