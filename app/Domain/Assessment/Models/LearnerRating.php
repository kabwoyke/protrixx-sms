<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Models;

use App\Domain\Audit\Concerns\Audited;
use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Assessment\LearnerRatingFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One learner's rating on one competency, value or issue for a term.
 *
 * @property string $id
 * @property string $learner_id
 * @property string $term_id
 * @property string $item_code
 * @property string $area
 * @property string $rating
 * @property string $framework_version
 */
#[UseFactory(LearnerRatingFactory::class)]
class LearnerRating extends Model
{
    use Audited;
    use BelongsToTenant;

    /** @use HasFactory<LearnerRatingFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['learner_id', 'term_id', 'class_group_id', 'item_code', 'area', 'rating', 'framework_version', 'entered_by_user_id'];
}
