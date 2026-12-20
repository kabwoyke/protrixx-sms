<?php

declare(strict_types=1);

namespace App\Domain\BulkOperations\Models;

use App\Domain\BulkOperations\BulkOperationType;
use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\BulkOperations\BulkOperationFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $user_id
 * @property BulkOperationType $type
 * @property string $status queued, running, done or failed
 * @property array<string, mixed> $input ids and choices only, never personal details
 * @property array<string, int>|null $result
 * @property string|null $error
 * @property Carbon $created_at
 */
#[UseFactory(BulkOperationFactory::class)]
class BulkOperation extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<BulkOperationFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['user_id', 'type', 'status', 'input', 'result', 'error', 'finished_at'];

    /** @var array<string, mixed> */
    protected $attributes = ['status' => 'queued'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['type' => BulkOperationType::class, 'input' => 'array', 'result' => 'array', 'finished_at' => 'datetime'];
    }

    public function isActive(): bool
    {
        return in_array($this->status, ['queued', 'running'], true);
    }

    public function finish(?string $error = null): void
    {
        $this->fill(['status' => $error === null ? 'done' : 'failed', 'error' => $error, 'finished_at' => now()])->save();
    }
}
