<?php

declare(strict_types=1);

namespace App\Domain\Timetable\Models;

use App\Domain\Audit\Concerns\Audited;
use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Timetable\PeriodFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One slot of a term's school day, the same on every day.
 *
 * @property string $id
 * @property string $term_id
 * @property string $name
 * @property string $starts_at HH:MM:SS
 * @property string $ends_at HH:MM:SS
 * @property bool $is_break
 */
#[UseFactory(PeriodFactory::class)]
class Period extends Model
{
    use Audited;
    use BelongsToTenant;

    /** @use HasFactory<PeriodFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['term_id', 'name', 'starts_at', 'ends_at', 'is_break'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_break' => 'boolean'];
    }

    /** @var array<string, mixed> */
    protected $attributes = ['is_break' => false];

    public function hours(): string
    {
        return substr($this->starts_at, 0, 5).'–'.substr($this->ends_at, 0, 5);
    }
}
