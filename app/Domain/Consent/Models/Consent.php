<?php

declare(strict_types=1);

namespace App\Domain\Consent\Models;

use App\Domain\Audit\Concerns\Audited;
use App\Domain\Consent\ConsentPurpose;
use App\Domain\Learners\Models\Guardian;
use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Consent\ConsentFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $learner_id
 * @property ConsentPurpose $purpose
 * @property string|null $guardian_id
 * @property Carbon $given_on
 * @property Carbon|null $withdrawn_at
 */
#[UseFactory(ConsentFactory::class)]
class Consent extends Model
{
    use Audited;
    use BelongsToTenant;

    /** @use HasFactory<ConsentFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['learner_id', 'purpose', 'guardian_id', 'given_on', 'recorded_by_user_id', 'withdrawn_at', 'withdrawn_by_user_id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['purpose' => ConsentPurpose::class, 'given_on' => 'date', 'withdrawn_at' => 'datetime'];
    }

    /**
     * Includes removed guardians: the register must still say who agreed.
     *
     * @return BelongsTo<Guardian, $this>
     */
    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class)->withTrashed();
    }
}
