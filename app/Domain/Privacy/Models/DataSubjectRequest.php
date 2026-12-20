<?php

declare(strict_types=1);

namespace App\Domain\Privacy\Models;

use App\Domain\Audit\Concerns\Audited;
use App\Domain\Learners\Models\Learner;
use App\Domain\Privacy\RequestType;
use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Privacy\DataSubjectRequestFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $learner_id
 * @property RequestType $type
 * @property string $status open, completed or rejected
 * @property string|null $requested_by
 * @property string|null $note
 * @property Carbon $received_on
 * @property Carbon|null $closed_at
 * @property-read Learner|null $learner null once erased
 */
#[UseFactory(DataSubjectRequestFactory::class)]
class DataSubjectRequest extends Model
{
    use Audited;
    use BelongsToTenant;

    /** @use HasFactory<DataSubjectRequestFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['learner_id', 'type', 'status', 'requested_by', 'note', 'received_on', 'closed_at', 'handled_by_user_id'];

    /** @var list<string> */
    protected $hidden = ['requested_by', 'note'];

    /** @var array<string, mixed> */
    protected $attributes = ['status' => 'open'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['type' => RequestType::class, 'requested_by' => 'encrypted', 'note' => 'encrypted', 'received_on' => 'date', 'closed_at' => 'datetime'];
    }

    /** @return BelongsTo<Learner, $this> */
    public function learner(): BelongsTo
    {
        return $this->belongsTo(Learner::class)->withTrashed();
    }
}
