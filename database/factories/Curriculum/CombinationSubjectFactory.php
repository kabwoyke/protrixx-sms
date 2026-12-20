<?php

declare(strict_types=1);

namespace Database\Factories\Curriculum;

use App\Domain\Curriculum\Models\CombinationSubject;
use App\Domain\Curriculum\Models\Subject;
use App\Domain\Curriculum\Models\SubjectCombination;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CombinationSubject>
 */
class CombinationSubjectFactory extends Factory
{
    protected $model = CombinationSubject::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['subject_combination_id' => SubjectCombination::factory(), 'subject_id' => Subject::factory()];
    }
}
