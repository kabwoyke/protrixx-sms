<?php

declare(strict_types=1);

namespace Database\Factories\Assessment;

use App\Domain\Assessment\Models\Exam;
use App\Domain\Assessment\Models\ExamSubject;
use App\Domain\Assessment\Models\GradingScheme;
use App\Domain\Curriculum\Models\Subject;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExamSubject>
 */
class ExamSubjectFactory extends Factory
{
    protected $model = ExamSubject::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'exam_id' => Exam::factory(),
            'subject_id' => Subject::factory()->state(['curriculum' => '844', 'band' => 'legacy']),
            'grading_scheme_id' => GradingScheme::factory()->published(),
            'method' => 'sum',
            'papers' => [['number' => 1, 'name' => 'Paper 1', 'out_of' => 100, 'weight' => null]],
        ];
    }
}
