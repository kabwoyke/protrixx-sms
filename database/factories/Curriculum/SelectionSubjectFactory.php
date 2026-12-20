<?php

declare(strict_types=1);

namespace Database\Factories\Curriculum;

use App\Domain\Curriculum\Models\SelectionSubject;
use App\Domain\Curriculum\Models\Subject;
use App\Domain\Curriculum\Models\SubjectSelection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SelectionSubject>
 */
class SelectionSubjectFactory extends Factory
{
    protected $model = SelectionSubject::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['subject_selection_id' => SubjectSelection::factory(), 'subject_id' => Subject::factory()];
    }
}
