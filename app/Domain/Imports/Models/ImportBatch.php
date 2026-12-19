<?php

declare(strict_types=1);

namespace App\Domain\Imports\Models;

use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Imports\ImportBatchFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string|null $academic_year_id
 * @property string $original_name
 * @property string $status checked, imported or rolled_back
 * @property int $total_rows
 * @property int $error_rows
 * @property int $imported_rows
 * @property Carbon|null $imported_at
 * @property Carbon|null $rolled_back_at
 * @property Carbon $created_at
 */
#[UseFactory(ImportBatchFactory::class)]
class ImportBatch extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<ImportBatchFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['academic_year_id', 'original_name', 'status', 'total_rows', 'error_rows', 'imported_rows', 'created_by_user_id', 'imported_at', 'rolled_back_at'];

    /** @var array<string, mixed> */
    protected $attributes = ['status' => 'checked'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['imported_at' => 'datetime', 'rolled_back_at' => 'datetime'];
    }

    /** @return HasMany<ImportRow, $this> */
    public function rows(): HasMany
    {
        return $this->hasMany(ImportRow::class);
    }
}
