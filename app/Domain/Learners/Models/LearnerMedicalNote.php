<?php

declare(strict_types=1);

namespace App\Domain\Learners\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

/**
 * Restricted data. Encrypted at rest; reading it needs learners:medical and is logged by
 * ViewMedicalNote. Not audited through the Audited trait, so its text never enters a log row.
 *
 * @property string $learner_id
 * @property string $alerts
 */
class LearnerMedicalNote extends Model
{
    use BelongsToTenant;
    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['learner_id', 'alerts'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['alerts' => 'encrypted'];
    }
}
