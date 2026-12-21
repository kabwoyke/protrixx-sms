<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Models;

use App\Domain\Audit\Concerns\Audited;
use App\Domain\Curriculum\Models\Subject;
use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Assessment\ExamSubjectFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * How one subject of an exam is examined and graded.
 *
 * @property string $id
 * @property string $exam_id
 * @property string $subject_id
 * @property string $grading_scheme_id the pinned published version with this subject's boundaries
 * @property string $method 'sum' or 'weighted'
 * @property list<array{number: int, name: string, out_of: int, weight: string|null}> $papers
 * @property-read Subject $subject
 * @property-read GradingScheme $scheme
 */
#[UseFactory(ExamSubjectFactory::class)]
class ExamSubject extends Model
{
    use Audited;
    use BelongsToTenant;

    /** @use HasFactory<ExamSubjectFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['exam_id', 'subject_id', 'grading_scheme_id', 'method', 'papers'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['papers' => 'array'];
    }

    /** @return BelongsTo<Subject, $this> */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /** @return BelongsTo<GradingScheme, $this> */
    public function scheme(): BelongsTo
    {
        return $this->belongsTo(GradingScheme::class, 'grading_scheme_id');
    }
}
