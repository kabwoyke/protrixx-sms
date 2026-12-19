<?php

declare(strict_types=1);

namespace App\Domain\Settings\Models;

use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Settings\TenantFeatureFlagFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Whether a school has a feature switched on. Written only by the Protrixx console.
 *
 * @property string $tenant_id
 * @property string $flag
 * @property bool $enabled
 */
#[UseFactory(TenantFeatureFlagFactory::class)]
class TenantFeatureFlag extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<TenantFeatureFlagFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['flag', 'enabled'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['enabled' => 'boolean'];
    }
}
