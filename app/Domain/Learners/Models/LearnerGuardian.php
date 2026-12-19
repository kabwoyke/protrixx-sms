<?php

declare(strict_types=1);

namespace App\Domain\Learners\Models;

use App\Domain\Audit\Concerns\Audited;
use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Learners\LearnerGuardianFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The link between a learner and a guardian (many to many), with what the guardian is to them.
 *
 * @property string $id
 * @property string $learner_id
 * @property string $guardian_id
 * @property string $relationship
 * @property bool $is_primary_payer
 * @property bool $is_emergency_contact
 * @property-read Guardian $guardian
 */
#[UseFactory(LearnerGuardianFactory::class)]
class LearnerGuardian extends Model
{
    use Audited;
    use BelongsToTenant;

    /** @use HasFactory<LearnerGuardianFactory> */
    use HasFactory;

    use HasUlids;

    protected $table = 'learner_guardian';

    /** @var list<string> */
    protected $fillable = ['learner_id', 'guardian_id', 'relationship', 'is_primary_payer', 'is_emergency_contact'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_primary_payer' => 'boolean', 'is_emergency_contact' => 'boolean'];
    }

    /** @return BelongsTo<Learner, $this> */
    public function learner(): BelongsTo
    {
        return $this->belongsTo(Learner::class);
    }

    /** @return BelongsTo<Guardian, $this> */
    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class);
    }
}
