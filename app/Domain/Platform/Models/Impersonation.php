<?php

declare(strict_types=1);

namespace App\Domain\Platform\Models;

use App\Models\User;
use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Platform\ImpersonationFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One support session by Protrixx staff acting as a school user. Tenant-owned.
 *
 * @property string $id
 * @property string $tenant_id
 * @property string $platform_admin_id
 * @property string $user_id
 * @property string $reason
 * @property string $token_hash
 * @property Carbon $expires_at
 * @property Carbon|null $consumed_at
 * @property Carbon|null $ended_at
 * @property string|null $ended_by
 */
#[UseFactory(ImpersonationFactory::class)]
class Impersonation extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<ImpersonationFactory> */
    use HasFactory;

    use HasUlids;

    /** The one-time link must be opened within this many seconds of being made. */
    public const LINK_LIFETIME_SECONDS = 120;

    /** @var list<string> */
    protected $fillable = ['platform_admin_id', 'user_id', 'reason', 'token_hash', 'expires_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'consumed_at' => 'datetime', 'ended_at' => 'datetime'];
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public function isActive(): bool
    {
        return $this->consumed_at !== null && $this->ended_at === null && $this->expires_at->isFuture();
    }

    /**
     * @return BelongsTo<PlatformAdmin, $this>
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(PlatformAdmin::class, 'platform_admin_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
