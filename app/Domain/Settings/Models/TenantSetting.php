<?php

declare(strict_types=1);

namespace App\Domain\Settings\Models;

use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Settings\TenantSettingFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A school's chosen value for one setting. Written only through SetTenantSetting.
 *
 * @property string $tenant_id
 * @property string $key
 * @property mixed $value
 */
#[UseFactory(TenantSettingFactory::class)]
class TenantSetting extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<TenantSettingFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['key', 'value'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['value' => 'json'];
    }
}
