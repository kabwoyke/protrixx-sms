<?php

declare(strict_types=1);

namespace App\Domain\Platform\Models;

use App\Domain\Audit\Concerns\Audited;
use App\Models\User;
use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Platform\SchoolMembershipFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Joins a global user to one school. Tenant-owned: read it only inside a tenant context.
 */
#[UseFactory(SchoolMembershipFactory::class)]
class SchoolMembership extends Model
{
    use Audited;
    use BelongsToTenant;

    /** @use HasFactory<SchoolMembershipFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['user_id', 'status'];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
