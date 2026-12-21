<?php

declare(strict_types=1);

namespace App\Domain\Reports\Models;

use App\Domain\Assessment\Models\Exam;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\School\Models\Term;
use App\Support\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Database\Factories\Reports\ReportRunFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The report cards of one class for one term.
 *
 * @property string $id
 * @property string $class_group_id
 * @property string $term_id
 * @property string|null $exam_id
 * @property CarbonImmutable $generated_at
 * @property-read ClassGroup $classGroup
 * @property-read Term $term
 */
#[UseFactory(ReportRunFactory::class)]
class ReportRun extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<ReportRunFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['class_group_id', 'term_id', 'exam_id', 'created_by_user_id', 'generated_at'];

    /** @return BelongsTo<ClassGroup, $this> */
    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class);
    }

    /** @return BelongsTo<Term, $this> */
    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }

    /** @return BelongsTo<Exam, $this> */
    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    /** @return HasMany<Report, $this> */
    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['generated_at' => 'immutable_datetime'];
    }
}
