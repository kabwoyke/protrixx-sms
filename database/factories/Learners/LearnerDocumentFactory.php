<?php

declare(strict_types=1);

namespace Database\Factories\Learners;

use App\Domain\Learners\Models\Learner;
use App\Domain\Learners\Models\LearnerDocument;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LearnerDocument>
 */
class LearnerDocumentFactory extends Factory
{
    protected $model = LearnerDocument::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['learner_id' => Learner::factory(), 'type' => 'other', 'original_name' => 'letter.pdf', 'path' => 'tenants/none/letter.pdf', 'mime' => 'application/pdf', 'size' => 1024];
    }
}
