<?php

declare(strict_types=1);

namespace Database\Factories\Reports;

use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Reports\Models\ReportRun;
use App\Domain\School\Models\Term;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReportRun>
 */
class ReportRunFactory extends Factory
{
    protected $model = ReportRun::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'class_group_id' => ClassGroup::factory(),
            'term_id' => fn (array $attributes) => Term::factory()->create([
                'academic_year_id' => ClassGroup::query()->whereKey($attributes['class_group_id'])->firstOrFail()->academic_year_id,
            ])->id,
            'generated_at' => now(),
        ];
    }
}
