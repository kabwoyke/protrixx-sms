<?php

declare(strict_types=1);

namespace App\Domain\Classes\Models;

use App\Domain\Audit\Concerns\Audited;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\School\Models\AcademicYear;
use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Classes\ClassGroupFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One level (and stream) in one academic year, for example "Grade 4 East, 2027".
 *
 * @property string $id
 * @property string $tenant_id
 * @property string $academic_year_id
 * @property string $level_id
 * @property string|null $stream_id
 * @property string|null $class_teacher_membership_id
 * @property-read AcademicYear $academicYear
 * @property-read Level $level
 * @property-read Stream|null $stream
 */
#[UseFactory(ClassGroupFactory::class)]
class ClassGroup extends Model
{
    use Audited;
    use BelongsToTenant;

    /** @use HasFactory<ClassGroupFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['academic_year_id', 'level_id', 'stream_id', 'class_teacher_membership_id'];

    /** @return BelongsTo<AcademicYear, $this> */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /** @return BelongsTo<Level, $this> */
    public function level(): BelongsTo
    {
        return $this->belongsTo(Level::class);
    }

    /** @return BelongsTo<Stream, $this> */
    public function stream(): BelongsTo
    {
        return $this->belongsTo(Stream::class);
    }

    /** @return BelongsTo<SchoolMembership, $this> */
    public function classTeacher(): BelongsTo
    {
        return $this->belongsTo(SchoolMembership::class, 'class_teacher_membership_id');
    }

    public function displayName(): string
    {
        return trim($this->level->name.' '.($this->stream->name ?? ''));
    }
}
