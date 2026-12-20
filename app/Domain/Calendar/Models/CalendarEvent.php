<?php

declare(strict_types=1);

namespace App\Domain\Calendar\Models;

use App\Domain\Audit\Concerns\Audited;
use App\Domain\Calendar\EventKind;
use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Calendar\CalendarEventFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $academic_year_id
 * @property EventKind $kind
 * @property string $title
 * @property Carbon $starts_on
 * @property Carbon $ends_on
 */
#[UseFactory(CalendarEventFactory::class)]
class CalendarEvent extends Model
{
    use Audited;
    use BelongsToTenant;

    /** @use HasFactory<CalendarEventFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['academic_year_id', 'kind', 'title', 'starts_on', 'ends_on'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['kind' => EventKind::class, 'starts_on' => 'date', 'ends_on' => 'date'];
    }
}
