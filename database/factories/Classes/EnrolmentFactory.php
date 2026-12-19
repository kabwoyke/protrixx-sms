<?php

declare(strict_types=1);

namespace Database\Factories\Classes;

use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Classes\Models\Enrolment;
use App\Domain\Learners\Models\Learner;
use App\Domain\School\Models\AcademicYear;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Enrolment>
 */
class EnrolmentFactory extends Factory
{
    protected $model = Enrolment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['learner_id' => Learner::factory(), 'class_group_id' => ClassGroup::factory(), 'academic_year_id' => AcademicYear::factory(), 'status' => 'active', 'started_on' => '2030-01-06'];
    }
}
