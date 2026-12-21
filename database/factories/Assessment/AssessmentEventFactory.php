<?php

declare(strict_types=1);

namespace Database\Factories\Assessment;

use App\Domain\Assessment\Models\Assessment;
use App\Domain\Assessment\Models\AssessmentEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssessmentEvent>
 */
class AssessmentEventFactory extends Factory
{
    protected $model = AssessmentEvent::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['assessment_id' => Assessment::factory(), 'action' => 'submitted'];
    }
}
