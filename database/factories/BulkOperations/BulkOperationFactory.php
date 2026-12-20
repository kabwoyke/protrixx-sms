<?php

declare(strict_types=1);

namespace Database\Factories\BulkOperations;

use App\Domain\BulkOperations\BulkOperationType;
use App\Domain\BulkOperations\Models\BulkOperation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BulkOperation>
 */
class BulkOperationFactory extends Factory
{
    protected $model = BulkOperation::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'type' => BulkOperationType::Rollover, 'status' => 'done', 'input' => []];
    }
}
