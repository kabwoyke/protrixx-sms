<?php

declare(strict_types=1);

namespace App\Domain\Staff\Models;

use App\Domain\Audit\Concerns\Audited;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Staff\EmploymentType;
use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Staff\StaffProfileFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $school_membership_id
 * @property string|null $tsc_no
 * @property EmploymentType $employment_type
 * @property string|null $job_title
 * @property Carbon|null $joined_on
 * @property list<string>|null $subjects
 */
#[UseFactory(StaffProfileFactory::class)]
class StaffProfile extends Model
{
    use Audited;
    use BelongsToTenant;

    /** @use HasFactory<StaffProfileFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['school_membership_id', 'tsc_no', 'employment_type', 'job_title', 'joined_on', 'subjects'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['employment_type' => EmploymentType::class, 'joined_on' => 'date', 'subjects' => 'array'];
    }

    /** @return BelongsTo<SchoolMembership, $this> */
    public function membership(): BelongsTo
    {
        return $this->belongsTo(SchoolMembership::class, 'school_membership_id');
    }

    /** @return HasMany<StaffQualification, $this> */
    public function qualifications(): HasMany
    {
        return $this->hasMany(StaffQualification::class)->orderByDesc('year_obtained');
    }

    /** @return HasMany<StaffContract, $this> */
    public function contracts(): HasMany
    {
        return $this->hasMany(StaffContract::class)->orderByDesc('starts_on');
    }
}
