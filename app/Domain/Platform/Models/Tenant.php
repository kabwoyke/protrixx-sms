<?php

declare(strict_types=1);

namespace App\Domain\Platform\Models;

use App\Domain\Platform\Enums\TenantStatus;
use App\Domain\Platform\Rules\SchoolSlug;
use App\Domain\School\Enums\Ownership;
use App\Domain\School\Enums\Residence;
use App\Support\Tenancy\Tenancy;
use Database\Factories\Platform\TenantFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

/**
 * A school. The root of tenancy, so it is global and deliberately has no BelongsToTenant.
 *
 * @property string $id
 * @property string $name
 * @property string $slug
 * @property TenantStatus $status
 * @property string|null $organization_id
 * @property Carbon|null $suspended_at
 * @property Ownership|null $ownership
 * @property Residence|null $residence
 * @property list<string>|null $levels
 * @property string|null $county
 * @property string|null $sub_county
 * @property string|null $uic
 * @property string|null $knec_code
 * @property string|null $nemis_code
 * @property string|null $accent_color
 * @property string|null $logo_path
 * @property string|null $signature_path
 * @property string|null $stamp_path
 * @property string|null $motto
 * @property string|null $postal_address
 * @property string|null $contact_phone
 * @property string|null $contact_email
 * @property int $onboarding_step
 * @property Carbon|null $onboarding_completed_at
 */
#[UseFactory(TenantFactory::class)]
class Tenant extends Model
{
    /** @use HasFactory<TenantFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['name', 'slug', 'organization_id'];

    /** @var array<string, mixed> */
    protected $attributes = ['status' => 'active'];

    protected static function booted(): void
    {
        static::saving(function (self $tenant): void {
            if (! SchoolSlug::isValid($tenant->slug)) {
                throw new InvalidArgumentException("Invalid school slug: {$tenant->slug}");
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TenantStatus::class,
            'suspended_at' => 'datetime',
            'ownership' => Ownership::class,
            'residence' => Residence::class,
            'levels' => 'array',
            'onboarding_completed_at' => 'datetime',
        ];
    }

    /** The school whose context is currently set (see Tenancy). */
    public static function current(): self
    {
        return self::query()->findOrFail(Tenancy::id());
    }

    public function isOnboarded(): bool
    {
        return $this->onboarding_completed_at !== null;
    }

    public function isActive(): bool
    {
        return $this->status === TenantStatus::Active;
    }

    public function suspend(): void
    {
        $this->forceFill(['status' => TenantStatus::Suspended, 'suspended_at' => now()])->save();
    }

    public function reactivate(): void
    {
        $this->forceFill(['status' => TenantStatus::Active, 'suspended_at' => null])->save();
    }

    /** Full host name for this school, for links and the platform console. */
    public function host(): string
    {
        return $this->slug.'.'.config('protrixx.central_domain');
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
