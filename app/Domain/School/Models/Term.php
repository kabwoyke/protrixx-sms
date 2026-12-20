<?php

declare(strict_types=1);

namespace App\Domain\School\Models;

use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\School\TermFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $tenant_id
 * @property string $academic_year_id
 * @property int $number
 * @property Carbon $starts_on
 * @property Carbon $ends_on
 * @property-read AcademicYear $academicYear
 */
#[UseFactory(TermFactory::class)]
class Term extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<TermFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['academic_year_id', 'number', 'starts_on', 'ends_on'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date'];
    }

    /**
     * @return BelongsTo<AcademicYear, $this>
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }
}
