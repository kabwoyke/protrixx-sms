<?php

declare(strict_types=1);

namespace Database\Factories\Classes;

use App\Domain\Classes\Models\LearnerStatusHistory;
use App\Domain\Learners\Models\Learner;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<LearnerStatusHistory>
 */
class LearnerStatusHistoryFactory extends Factory
{
    protected $model = LearnerStatusHistory::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['learner_id' => Learner::factory(), 'action' => 'enrol', 'effective_on' => '2030-01-06', 'batch_id' => (string) Str::ulid()];
    }
}
