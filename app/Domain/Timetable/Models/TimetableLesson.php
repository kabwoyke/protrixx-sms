<?php

declare(strict_types=1);

namespace App\Domain\Timetable\Models;

use App\Domain\Audit\Concerns\Audited;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Curriculum\Models\SubjectAllocation;
use App\Domain\Platform\Models\SchoolMembership;
use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Timetable\TimetableLessonFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One lesson of one class in one slot. Class, teacher and block are copied from the allocation so the
 * database can reject clashes.
 *
 * @property string $id
 * @property string $term_id
 * @property int $day 1 is Monday
 * @property string $period_id
 * @property string $allocation_id
 * @property string $class_group_id
 * @property string|null $teacher_membership_id
 * @property string|null $room_id
 * @property string|null $block
 * @property-read SubjectAllocation $allocation
 * @property-read Period $period
 * @property-read ClassGroup $classGroup
 * @property-read Room|null $room
 * @property-read SchoolMembership|null $teacher
 */
#[UseFactory(TimetableLessonFactory::class)]
class TimetableLesson extends Model
{
    use Audited;
    use BelongsToTenant;

    /** @use HasFactory<TimetableLessonFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['term_id', 'day', 'period_id', 'allocation_id', 'class_group_id', 'teacher_membership_id', 'room_id', 'block'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['day' => 'integer'];
    }

    /** @return BelongsTo<Period, $this> */
    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    /** @return BelongsTo<SubjectAllocation, $this> */
    public function allocation(): BelongsTo
    {
        return $this->belongsTo(SubjectAllocation::class, 'allocation_id');
    }

    /** @return BelongsTo<ClassGroup, $this> */
    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class);
    }

    /** @return BelongsTo<Room, $this> */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /** @return BelongsTo<SchoolMembership, $this> */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(SchoolMembership::class, 'teacher_membership_id');
    }
}
