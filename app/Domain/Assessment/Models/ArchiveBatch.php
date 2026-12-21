<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Models;

use App\Domain\Audit\Concerns\Audited;
use App\Support\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Database\Factories\Assessment\ArchiveBatchFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One imported file of old results.
 *
 * @property string $id
 * @property string $original_name
 * @property int $total_rows
 * @property CarbonImmutable|null $rolled_back_at
 * @property CarbonImmutable $created_at
 */
#[UseFactory(ArchiveBatchFactory::class)]
class ArchiveBatch extends Model
{
    use Audited;
    use BelongsToTenant;

    /** @use HasFactory<ArchiveBatchFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['original_name', 'total_rows', 'created_by_user_id', 'rolled_back_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['total_rows' => 'integer', 'rolled_back_at' => 'immutable_datetime', 'created_at' => 'immutable_datetime'];
    }
}
