<?php

declare(strict_types=1);

namespace Database\Factories\Assessment;

use App\Domain\Assessment\Models\NationalResult;
use App\Domain\Learners\Models\Learner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NationalResult>
 */
class NationalResultFactory extends Factory
{
    protected $model = NationalResult::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['learner_id' => Learner::factory(), 'exam' => 'kpsea', 'year' => 2030, 'subject' => 'Test Subject', 'level' => 'ME', 'score' => '60'];
    }
}
