<?php

declare(strict_types=1);

namespace App\Domain\Admissions\Models;

use App\Domain\Admissions\ApplicationStatus;
use App\Domain\Audit\Concerns\Audited;
use App\Domain\Classes\Models\Level;
use App\Domain\Learners\Models\Learner;
use App\Domain\School\Models\AcademicYear;
use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Admissions\AdmissionApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $academic_year_id
 * @property string $level_id
 * @property string $first_name
 * @property string|null $middle_name
 * @property string $last_name
 * @property string $gender
 * @property Carbon $date_of_birth
 * @property string|null $previous_school
 * @property string $guardian_name
 * @property string $guardian_phone
 * @property string|null $guardian_email
 * @property string $relationship
 * @property string $preferred_language
 * @property string|null $pathway
 * @property string|null $subject_combination
 * @property ApplicationStatus $status
 * @property Carbon $applied_on
 * @property Carbon|null $interview_on
 * @property string|null $interview_notes
 * @property Carbon|null $decided_on
 * @property string|null $decision_note
 * @property string|null $learner_id
 * @property-read Level $level
 * @property-read AcademicYear $academicYear
 * @property-read Learner|null $learner
 */
#[UseFactory(AdmissionApplicationFactory::class)]
class AdmissionApplication extends Model
{
    use Audited;
    use BelongsToTenant;

    /** @use HasFactory<AdmissionApplicationFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = [
        'academic_year_id', 'level_id', 'first_name', 'middle_name', 'last_name', 'gender', 'date_of_birth', 'previous_school',
        'guardian_name', 'guardian_phone', 'guardian_email', 'relationship', 'preferred_language', 'pathway', 'subject_combination',
        'status', 'applied_on', 'interview_on', 'interview_notes', 'decided_on', 'decision_note', 'learner_id',
    ];

    /**
     * Free text about a child stays out of the audit trail.
     *
     * @var list<string>
     */
    protected $hidden = ['interview_notes', 'decision_note'];

    /** @var array<string, mixed> */
    protected $attributes = ['status' => 'applied'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['status' => ApplicationStatus::class, 'date_of_birth' => 'date', 'applied_on' => 'date', 'interview_on' => 'date', 'decided_on' => 'date'];
    }

    public function fullName(): string
    {
        return trim(implode(' ', array_filter([$this->first_name, $this->middle_name, $this->last_name])));
    }

    /** @return BelongsTo<Level, $this> */
    public function level(): BelongsTo
    {
        return $this->belongsTo(Level::class);
    }

    /** @return BelongsTo<AcademicYear, $this> */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /** @return BelongsTo<Learner, $this> */
    public function learner(): BelongsTo
    {
        return $this->belongsTo(Learner::class);
    }
}
