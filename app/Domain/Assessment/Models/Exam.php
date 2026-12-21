<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Models;

use App\Domain\Assessment\ExamKind;
use App\Domain\Audit\Concerns\Audited;
use App\Domain\Classes\Models\Level;
use App\Domain\School\Models\Term;
use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Assessment\ExamFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One 8-4-4 exam of one form in one term.
 *
 * @property string $id
 * @property string $term_id
 * @property string $level_id
 * @property ExamKind $kind
 * @property string $name
 * @property string $grading_scheme_id holds the mean grade rule
 * @property list<array{exam_id: string, percent: string}>|null $components only for a combined exam
 * @property-read Term $term
 * @property-read Level $level
 * @property-read GradingScheme $scheme
 */
#[UseFactory(ExamFactory::class)]
class Exam extends Model
{
    use Audited;
    use BelongsToTenant;

    /** @use HasFactory<ExamFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['term_id', 'level_id', 'kind', 'name', 'grading_scheme_id', 'components', 'created_by_user_id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['kind' => ExamKind::class, 'components' => 'array'];
    }

    /** @return BelongsTo<Term, $this> */
    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }

    /** @return BelongsTo<Level, $this> */
    public function level(): BelongsTo
    {
        return $this->belongsTo(Level::class);
    }

    /** @return BelongsTo<GradingScheme, $this> */
    public function scheme(): BelongsTo
    {
        return $this->belongsTo(GradingScheme::class, 'grading_scheme_id');
    }

    /** @return HasMany<ExamSubject, $this> */
    public function subjects(): HasMany
    {
        return $this->hasMany(ExamSubject::class);
    }
}
