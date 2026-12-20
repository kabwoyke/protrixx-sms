<?php

declare(strict_types=1);

namespace App\Domain\Curriculum\Models;

use App\Domain\Audit\Concerns\Audited;
use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Curriculum\OfferedPathwayFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A senior pathway this school offers.
 *
 * @property string $pathway
 */
#[UseFactory(OfferedPathwayFactory::class)]
class OfferedPathway extends Model
{
    use Audited;
    use BelongsToTenant;

    /** @use HasFactory<OfferedPathwayFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['pathway'];
}
