<?php

declare(strict_types=1);

namespace Database\Factories\Learners;

use App\Domain\Learners\Models\Guardian;
use App\Domain\Learners\Models\Learner;
use App\Domain\Learners\Models\LearnerGuardian;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LearnerGuardian>
 */
class LearnerGuardianFactory extends Factory
{
    protected $model = LearnerGuardian::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['learner_id' => Learner::factory(), 'guardian_id' => Guardian::factory(), 'relationship' => 'mother', 'is_primary_payer' => false, 'is_emergency_contact' => false];
    }
}
