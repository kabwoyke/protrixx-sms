<?php

declare(strict_types=1);

namespace App\Domain\Imports\Models;

use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Imports\ImportRowFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $import_batch_id
 * @property int $row_number
 * @property array<string, string>|null $data
 * @property list<string>|null $errors
 * @property string|null $learner_id
 * @property string|null $guardian_id the guardian this row created, if it created one
 */
#[UseFactory(ImportRowFactory::class)]
class ImportRow extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<ImportRowFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['import_batch_id', 'row_number', 'data', 'errors', 'learner_id', 'guardian_id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['data' => 'encrypted:array', 'errors' => 'array'];
    }
}
