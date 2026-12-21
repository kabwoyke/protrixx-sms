<?php

declare(strict_types=1);

namespace Database\Factories\Assessment;

use App\Domain\Assessment\Models\ArchiveBatch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ArchiveBatch>
 */
class ArchiveBatchFactory extends Factory
{
    protected $model = ArchiveBatch::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['original_name' => 'archive.csv', 'total_rows' => 1];
    }
}
