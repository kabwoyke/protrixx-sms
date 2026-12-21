<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Models;

use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Assessment\SyncOperationFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A change already applied, by the key the device gave it. Holds no learner data.
 *
 * @property string $user_id
 * @property string $idempotency_key
 * @property string $payload_hash
 * @property string $status
 */
#[UseFactory(SyncOperationFactory::class)]
class SyncOperation extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<SyncOperationFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['user_id', 'idempotency_key', 'payload_hash', 'status'];
}
