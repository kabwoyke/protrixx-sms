<?php

declare(strict_types=1);

namespace Database\Factories\Classes;

use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Classes\Models\Level;
use App\Domain\School\Models\AcademicYear;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClassGroup>
 */
class ClassGroupFactory extends Factory
{
    protected $model = ClassGroup::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['academic_year_id' => AcademicYear::factory(), 'level_id' => Level::factory(), 'stream_id' => null, 'class_teacher_membership_id' => null];
    }
}
