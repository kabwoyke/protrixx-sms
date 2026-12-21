<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Models;

use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Assessment\AssessmentEventFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Who submitted, locked or unlocked an assessment, and why. Append-only, in the database too.
 *
 * @property string $action
 * @property string|null $reason
 * @property string|null $user_id
 */
#[UseFactory(AssessmentEventFactory::class)]
class AssessmentEvent extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<AssessmentEventFactory> */
    use HasFactory;

    use HasUlids;

    public const UPDATED_AT = null;

    protected $dateFormat = 'Y-m-d H:i:s.u';

    /** @var list<string> */
    protected $fillable = ['assessment_id', 'action', 'reason', 'user_id'];
}
