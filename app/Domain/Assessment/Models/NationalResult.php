<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Models;

use App\Domain\Assessment\NationalExam;
use App\Domain\Audit\Concerns\Audited;
use App\Domain\Learners\Models\Learner;
use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Assessment\NationalResultFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One subject on a learner's KPSEA or KJSEA result slip.
 *
 * @property string $id
 * @property string $learner_id
 * @property NationalExam $exam
 * @property int $year
 * @property string $subject
 * @property string|null $level
 * @property string|null $score
 */
#[UseFactory(NationalResultFactory::class)]
class NationalResult extends Model
{
    use Audited;
    use BelongsToTenant;

    /** @use HasFactory<NationalResultFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['learner_id', 'exam', 'year', 'subject', 'level', 'score', 'entered_by_user_id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['exam' => NationalExam::class, 'year' => 'integer'];
    }

    /** @return BelongsTo<Learner, $this> */
    public function learner(): BelongsTo
    {
        return $this->belongsTo(Learner::class);
    }
}
