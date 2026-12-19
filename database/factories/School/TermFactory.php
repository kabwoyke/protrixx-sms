<?php

declare(strict_types=1);

namespace Database\Factories\School;

use App\Domain\School\Models\AcademicYear;
use App\Domain\School\Models\Term;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Term>
 */
class TermFactory extends Factory
{
    protected $model = Term::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['academic_year_id' => AcademicYear::factory(), 'number' => 1, 'starts_on' => '2031-01-06', 'ends_on' => '2031-04-04'];
    }
}
