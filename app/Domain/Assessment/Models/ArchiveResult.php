<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Models;

use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Assessment\ArchiveResultFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One line of an old result, as it was recorded then. Never regraded, never edited.
 *
 * @property string $id
 * @property string $archive_batch_id
 * @property string $learner_id
 * @property string $exam_type
 * @property int $year
 * @property string $level
 * @property int $term
 * @property string $subject
 * @property string|null $score
 * @property int|null $out_of
 * @property string|null $grade
 * @property string|null $points
 */
#[UseFactory(ArchiveResultFactory::class)]
class ArchiveResult extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<ArchiveResultFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['archive_batch_id', 'learner_id', 'exam_type', 'year', 'level', 'term', 'subject', 'score', 'out_of', 'grade', 'points'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['year' => 'integer', 'term' => 'integer', 'out_of' => 'integer'];
    }
}
