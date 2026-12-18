<?php

declare(strict_types=1);

namespace App\Domain\Platform\Models;

use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Platform\TenancyProbeFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Phase 0 harness model for the isolation tests. Removed in Phase 1 (see its migration).
 */
#[UseFactory(TenancyProbeFactory::class)]
class TenancyProbe extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<TenancyProbeFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['title'];
}
