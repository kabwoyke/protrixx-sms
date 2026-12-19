<?php

declare(strict_types=1);

namespace App\Domain\School\Models;

use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\School\AcademicYearFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $tenant_id
 * @property int $year
 * @property Carbon $starts_on
 * @property Carbon $ends_on
 */
#[UseFactory(AcademicYearFactory::class)]
class AcademicYear extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<AcademicYearFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['year', 'starts_on', 'ends_on'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date'];
    }

    /**
     * @return HasMany<Term, $this>
     */
    public function terms(): HasMany
    {
        return $this->hasMany(Term::class)->orderBy('number');
    }
}
