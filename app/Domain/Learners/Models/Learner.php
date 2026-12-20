<?php

declare(strict_types=1);

namespace App\Domain\Learners\Models;

use App\Domain\Audit\Concerns\Audited;
use App\Domain\Classes\Models\Enrolment;
use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Learners\LearnerFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Laravel\Scout\Attributes\SearchUsingFullText;
use Laravel\Scout\Attributes\SearchUsingPrefix;
use Laravel\Scout\Searchable;

/**
 * @property string $id
 * @property string $tenant_id
 * @property string $admission_no
 * @property string $first_name
 * @property string|null $middle_name
 * @property string $last_name
 * @property string $gender
 * @property Carbon $date_of_birth
 * @property string|null $upi
 * @property string|null $knec_assessment_no
 * @property string|null $birth_certificate_no
 * @property string|null $county
 * @property list<string>|null $special_needs
 * @property string|null $previous_school
 * @property Carbon|null $admitted_on
 * @property string $status
 * @property string|null $photo_path
 * @property Carbon|null $processing_restricted_at
 */
#[UseFactory(LearnerFactory::class)]
class Learner extends Model
{
    use Audited;
    use BelongsToTenant;

    /** @use HasFactory<LearnerFactory> */
    use HasFactory;

    use HasUlids;
    use Searchable;
    use SoftDeletes;

    /**
     * The photo is reached only through LearnerPhoto, which checks consent.
     *
     * @var list<string>
     */
    protected $hidden = ['photo_path'];

    /** @var array<string, mixed> */
    protected $attributes = ['status' => 'active'];

    /** @var list<string> */
    protected $fillable = [
        'admission_no', 'first_name', 'middle_name', 'last_name', 'gender', 'date_of_birth', 'upi', 'knec_assessment_no',
        'birth_certificate_no', 'county', 'special_needs', 'previous_school', 'admitted_on', 'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['processing_restricted_at' => 'datetime', 'date_of_birth' => 'date', 'admitted_on' => 'date', 'special_needs' => 'array'];
    }

    /**
     * What search looks at. The database driver reads the columns themselves, so nothing is copied
     * into an index and the school scope applies to every search.
     *
     * @return array<string, mixed>
     */
    #[SearchUsingPrefix(['admission_no', 'upi', 'knec_assessment_no', 'first_name', 'middle_name', 'last_name', 'short_name', 'sort_name'])]
    #[SearchUsingFullText(['full_name'])]
    public function toSearchableArray(): array
    {
        return array_fill_keys(['admission_no', 'upi', 'knec_assessment_no', 'first_name', 'middle_name', 'last_name', 'short_name', 'sort_name', 'full_name'], null);
    }

    public function fullName(): string
    {
        return trim(implode(' ', array_filter([$this->first_name, $this->middle_name, $this->last_name])));
    }

    /** @return HasMany<LearnerGuardian, $this> */
    public function guardianLinks(): HasMany
    {
        return $this->hasMany(LearnerGuardian::class);
    }

    /** @return HasMany<LearnerDocument, $this> */
    public function documents(): HasMany
    {
        return $this->hasMany(LearnerDocument::class);
    }

    /** @return HasOne<LearnerMedicalNote, $this> */
    public function medicalNote(): HasOne
    {
        return $this->hasOne(LearnerMedicalNote::class);
    }

    /** @return HasMany<Enrolment, $this> */
    public function enrolments(): HasMany
    {
        return $this->hasMany(Enrolment::class);
    }
}
