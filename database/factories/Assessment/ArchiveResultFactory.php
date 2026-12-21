<?php

declare(strict_types=1);

namespace Database\Factories\Assessment;

use App\Domain\Assessment\Models\ArchiveBatch;
use App\Domain\Assessment\Models\ArchiveResult;
use App\Domain\Learners\Models\Learner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ArchiveResult>
 */
class ArchiveResultFactory extends Factory
{
    protected $model = ArchiveResult::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'archive_batch_id' => ArchiveBatch::factory(),
            'learner_id' => Learner::factory(),
            'exam_type' => 'kcpe',
            'year' => 2023,
            'level' => '',
            'term' => 0,
            'subject' => 'Subject '.fake()->unique()->numberBetween(1, 100000),
            'score' => '60',
            'out_of' => 100,
        ];
    }
}
