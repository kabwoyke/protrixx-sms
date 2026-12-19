<?php

declare(strict_types=1);

namespace App\Domain\Classes\Models;

use App\Domain\Classes\LifecycleAction;
use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Classes\LearnerStatusHistoryFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One thing that happened to one learner. Rows are only ever added.
 *
 * @property string $id
 * @property string $learner_id
 * @property string $action a LifecycleAction value, or "moved"
 * @property string|null $from_class_group_id
 * @property string|null $to_class_group_id
 * @property Carbon $effective_on
 * @property string|null $note
 * @property string $batch_id
 * @property-read ClassGroup|null $fromClass
 * @property-read ClassGroup|null $toClass
 */
#[UseFactory(LearnerStatusHistoryFactory::class)]
class LearnerStatusHistory extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<LearnerStatusHistoryFactory> */
    use HasFactory;

    use HasUlids;

    public const UPDATED_AT = null;

    /** Recorded when a learner changes class inside one year. */
    public const MOVED = 'moved';

    protected $table = 'learner_status_history';

    /** @var string */
    protected $dateFormat = 'Y-m-d H:i:s.u';

    /** @var list<string> */
    protected $fillable = ['learner_id', 'action', 'from_class_group_id', 'to_class_group_id', 'effective_on', 'note', 'batch_id', 'recorded_by_user_id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['effective_on' => 'date'];
    }

    /** @return BelongsTo<ClassGroup, $this> */
    public function fromClass(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class, 'from_class_group_id');
    }

    /** @return BelongsTo<ClassGroup, $this> */
    public function toClass(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class, 'to_class_group_id');
    }
}
