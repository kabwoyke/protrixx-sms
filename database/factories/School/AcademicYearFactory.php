<?php

declare(strict_types=1);

namespace Database\Factories\School;

use App\Domain\School\Models\AcademicYear;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AcademicYear>
 */
class AcademicYearFactory extends Factory
{
    protected $model = AcademicYear::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $year = fake()->unique()->numberBetween(2030, 2090);

        return ['year' => $year, 'starts_on' => "{$year}-01-06", 'ends_on' => "{$year}-11-28"];
    }
}
