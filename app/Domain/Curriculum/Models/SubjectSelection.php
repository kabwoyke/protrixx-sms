<?php

declare(strict_types=1);

namespace App\Domain\Curriculum\Models;

use App\Domain\Audit\Concerns\Audited;
use App\Support\Logging\RedactSensitiveData;
use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Curriculum\SubjectSelectionFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * A learner's subjects from one date until the next change.
 *
 * @property string $id
 * @property string $learner_id
 * @property string $band
 * @property string|null $subject_combination_id
 * @property Carbon $chosen_on
 * @property Carbon|null $ended_on
 * @property string|null $reason
 * @property-read SubjectCombination|null $combination
 * @property-read Collection<int, Subject> $subjects
 */
#[UseFactory(SubjectSelectionFactory::class)]
class SubjectSelection extends Model
{
    use Audited;
    use BelongsToTenant;

    /** @use HasFactory<SubjectSelectionFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['learner_id', 'band', 'subject_combination_id', 'chosen_on', 'ended_on', 'reason', 'recorded_by_user_id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['chosen_on' => 'date', 'ended_on' => 'date'];
    }

    /** @return BelongsTo<SubjectCombination, $this> */
    public function combination(): BelongsTo
    {
        return $this->belongsTo(SubjectCombination::class, 'subject_combination_id');
    }

    /**
     * Read only: rows are written through SelectionSubject, which carries the school.
     *
     * @return BelongsToMany<Subject, $this>
     */
    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, (new SelectionSubject)->getTable(), 'subject_selection_id', 'subject_id')->orderBy('name');
    }

    /**
     * The reason is free text about a child: it never reaches the append-only audit trail.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    protected function auditable(array $attributes): array
    {
        $values = array_diff_key($attributes, array_flip(['created_at', 'updated_at', 'current_key']));

        return ($values['reason'] ?? null) === null ? $values : ['reason' => RedactSensitiveData::MASK] + $values;
    }
}
