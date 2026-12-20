<?php

declare(strict_types=1);

namespace Database\Factories\Curriculum;

use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Curriculum\Models\Subject;
use App\Domain\Curriculum\Models\SubjectAllocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubjectAllocation>
 */
class SubjectAllocationFactory extends Factory
{
    protected $model = SubjectAllocation::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['class_group_id' => ClassGroup::factory(), 'subject_id' => Subject::factory(), 'lessons_per_week' => 4];
    }
}
