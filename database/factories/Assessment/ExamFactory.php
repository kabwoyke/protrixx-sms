<?php

declare(strict_types=1);

namespace Database\Factories\Assessment;

use App\Domain\Assessment\ExamKind;
use App\Domain\Assessment\Models\Exam;
use App\Domain\Assessment\Models\GradingScheme;
use App\Domain\Classes\Models\Level;
use App\Domain\School\Models\Term;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Exam>
 */
class ExamFactory extends Factory
{
    protected $model = Exam::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'term_id' => Term::factory(),
            'level_id' => Level::factory()->state(['band' => 'legacy']),
            'kind' => ExamKind::EndTerm,
            'name' => 'Exam '.fake()->unique()->numberBetween(1, 100000),
            'grading_scheme_id' => GradingScheme::factory()->published(),
        ];
    }
}
