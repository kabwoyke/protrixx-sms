<?php

declare(strict_types=1);

namespace Database\Factories\Reports;

use App\Domain\Learners\Models\Learner;
use App\Domain\Reports\Models\Report;
use App\Domain\Reports\Models\ReportRun;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Report>
 */
class ReportFactory extends Factory
{
    protected $model = Report::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['report_run_id' => ReportRun::factory(), 'learner_id' => Learner::factory(), 'snapshot' => ['template' => 'cbc-1', 'subjects' => [], 'comment' => null]];
    }
}
