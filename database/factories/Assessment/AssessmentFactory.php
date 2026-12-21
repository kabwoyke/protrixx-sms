<?php

declare(strict_types=1);

namespace Database\Factories\Assessment;

use App\Domain\Assessment\AssessmentType;
use App\Domain\Assessment\Models\Assessment;
use App\Domain\Assessment\Models\GradingScheme;
use App\Domain\Curriculum\Models\SubjectAllocation;
use App\Domain\School\Models\Term;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Assessment>
 */
class AssessmentFactory extends Factory
{
    protected $model = Assessment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'allocation_id' => SubjectAllocation::factory(),
            // The term must belong to the class's year.
            'term_id' => fn (array $attributes) => Term::factory()->create([
                'academic_year_id' => SubjectAllocation::query()->with('classGroup')->whereKey($attributes['allocation_id'])->firstOrFail()->classGroup->academic_year_id,
            ])->id,
            'grading_scheme_id' => GradingScheme::factory()->published(),
            'type' => AssessmentType::EndTerm,
            'title' => 'Assessment '.fake()->unique()->numberBetween(1, 100000),
            'out_of' => 100,
        ];
    }
}
