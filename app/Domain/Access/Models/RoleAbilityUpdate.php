<?php

declare(strict_types=1);

namespace App\Domain\Access\Models;

use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Access\RoleAbilityUpdateFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $batch
 */
#[UseFactory(RoleAbilityUpdateFactory::class)]
class RoleAbilityUpdate extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<RoleAbilityUpdateFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['batch'];
}
