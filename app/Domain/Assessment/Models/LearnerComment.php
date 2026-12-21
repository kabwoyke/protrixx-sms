<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Models;

use App\Domain\Audit\Concerns\Audited;
use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Assessment\LearnerCommentFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * The class teacher's comment on a learner for a term.
 *
 * @property string $id
 * @property string $learner_id
 * @property string $term_id
 * @property string $body
 */
#[UseFactory(LearnerCommentFactory::class)]
class LearnerComment extends Model
{
    use Audited;
    use BelongsToTenant;

    /** @use HasFactory<LearnerCommentFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['learner_id', 'term_id', 'class_group_id', 'body', 'entered_by_user_id'];

    /**
     * What someone wrote about a child stays out of the audit trail; that it changed does not.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    protected function auditable(array $attributes): array
    {
        if (array_key_exists('body', $attributes)) {
            $attributes['body'] = '[comment]';
        }

        return array_diff_key($attributes, array_flip(['created_at', 'updated_at']));
    }
}
