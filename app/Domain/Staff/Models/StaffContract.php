<?php

declare(strict_types=1);

namespace App\Domain\Staff\Models;

use App\Domain\Audit\Concerns\Audited;
use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Staff\StaffContractFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $staff_profile_id
 * @property Carbon $starts_on
 * @property Carbon|null $ends_on
 * @property string|null $note
 */
#[UseFactory(StaffContractFactory::class)]
class StaffContract extends Model
{
    use Audited;
    use BelongsToTenant;

    /** @use HasFactory<StaffContractFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['staff_profile_id', 'starts_on', 'ends_on', 'note'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date'];
    }
}
