<?php

declare(strict_types=1);

namespace Database\Factories\Imports;

use App\Domain\Imports\Models\ImportBatch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ImportBatch>
 */
class ImportBatchFactory extends Factory
{
    protected $model = ImportBatch::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['original_name' => 'learners.csv'];
    }
}
