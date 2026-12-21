<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Models;

use App\Domain\Assessment\AssessmentStatus;
use App\Domain\Assessment\AssessmentType;
use App\Domain\Audit\Concerns\Audited;
use App\Domain\Curriculum\Models\CatalogueSubStrand;
use App\Domain\Curriculum\Models\SubjectAllocation;
use App\Domain\School\Models\Term;
use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Assessment\AssessmentFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $term_id
 * @property string $allocation_id
 * @property string $grading_scheme_id the pinned published version
 * @property string|null $sub_strand_id
 * @property string|null $exam_id
 * @property int|null $paper_number
 * @property AssessmentType $type
 * @property string $title
 * @property int|null $out_of null when a level is recorded directly
 * @property AssessmentStatus $status
 * @property string|null $submitted_by_user_id
 * @property-read Term $term
 * @property-read SubjectAllocation $allocation
 * @property-read GradingScheme $scheme
 * @property-read CatalogueSubStrand|null $subStrand
 */
#[UseFactory(AssessmentFactory::class)]
class Assessment extends Model
{
    use Audited;
    use BelongsToTenant;

    /** @use HasFactory<AssessmentFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['term_id', 'allocation_id', 'grading_scheme_id', 'sub_strand_id', 'exam_id', 'paper_number', 'type', 'title', 'out_of', 'created_by_user_id', 'status', 'submitted_by_user_id'];

    /** @var array<string, mixed> */
    protected $attributes = ['status' => 'draft'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['type' => AssessmentType::class, 'status' => AssessmentStatus::class, 'out_of' => 'integer', 'paper_number' => 'integer'];
    }

    /** @return BelongsTo<Term, $this> */
    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }

    /** @return BelongsTo<SubjectAllocation, $this> */
    public function allocation(): BelongsTo
    {
        return $this->belongsTo(SubjectAllocation::class, 'allocation_id');
    }

    /** @return BelongsTo<GradingScheme, $this> */
    public function scheme(): BelongsTo
    {
        return $this->belongsTo(GradingScheme::class, 'grading_scheme_id');
    }

    /** @return BelongsTo<CatalogueSubStrand, $this> */
    public function subStrand(): BelongsTo
    {
        return $this->belongsTo(CatalogueSubStrand::class, 'sub_strand_id');
    }
}
