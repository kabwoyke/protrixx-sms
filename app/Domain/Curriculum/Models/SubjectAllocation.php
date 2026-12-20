<?php

declare(strict_types=1);

namespace App\Domain\Curriculum\Models;

use App\Domain\Audit\Concerns\Audited;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Platform\Models\SchoolMembership;
use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Curriculum\SubjectAllocationFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One subject taken by one class.
 *
 * @property string $id
 * @property string $class_group_id
 * @property string $subject_id
 * @property string|null $teacher_membership_id
 * @property int $lessons_per_week
 * @property string|null $block
 * @property-read ClassGroup $classGroup
 * @property-read Subject $subject
 * @property-read SchoolMembership|null $teacher
 */
#[UseFactory(SubjectAllocationFactory::class)]
class SubjectAllocation extends Model
{
    use Audited;
    use BelongsToTenant;

    /** @use HasFactory<SubjectAllocationFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['class_group_id', 'subject_id', 'teacher_membership_id', 'lessons_per_week', 'block'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['lessons_per_week' => 'integer'];
    }

    /** @return BelongsTo<ClassGroup, $this> */
    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class);
    }

    /** @return BelongsTo<Subject, $this> */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /** @return BelongsTo<SchoolMembership, $this> */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(SchoolMembership::class, 'teacher_membership_id');
    }
}
