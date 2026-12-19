<?php

declare(strict_types=1);

namespace Database\Factories\Imports;

use App\Domain\Imports\Models\ImportBatch;
use App\Domain\Imports\Models\ImportRow;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ImportRow>
 */
class ImportRowFactory extends Factory
{
    protected $model = ImportRow::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['import_batch_id' => ImportBatch::factory(), 'row_number' => 2, 'data' => ['first_name' => 'Amani']];
    }
}
