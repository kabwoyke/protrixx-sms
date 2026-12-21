<?php

declare(strict_types=1);

namespace Database\Factories\Assessment;

use App\Domain\Assessment\Models\SyncOperation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<SyncOperation>
 */
class SyncOperationFactory extends Factory
{
    protected $model = SyncOperation::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['user_id' => (string) Str::ulid(), 'idempotency_key' => (string) Str::uuid(), 'payload_hash' => hash('sha256', (string) Str::uuid()), 'status' => 'applied'];
    }
}
