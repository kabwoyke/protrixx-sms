<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Models;

use App\Domain\Audit\Concerns\Audited;
use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Assessment\AssessmentResultFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One learner's mark or level in one assessment.
 *
 * @property string $id
 * @property string $assessment_id
 * @property string $learner_id
 * @property string|null $score
 * @property string|null $percent
 * @property string|null $level
 * @property string|null $points
 * @property bool $is_absent
 * @property bool $is_exempt
 * @property int $revision
 * @property array{score: string|null, level: string|null, absent: bool, exempt?: bool}|null $conflict
 */
#[UseFactory(AssessmentResultFactory::class)]
class AssessmentResult extends Model
{
    use Audited;
    use BelongsToTenant;

    /** @use HasFactory<AssessmentResultFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['assessment_id', 'learner_id', 'score', 'percent', 'level', 'points', 'is_absent', 'is_exempt', 'revision', 'conflict', 'entered_by_user_id'];

    /** @var array<string, mixed> */
    protected $attributes = ['is_absent' => false, 'is_exempt' => false];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_absent' => 'boolean', 'is_exempt' => 'boolean', 'revision' => 'integer', 'conflict' => 'array'];
    }
}
