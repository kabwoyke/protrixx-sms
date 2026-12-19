<?php

declare(strict_types=1);

namespace App\Domain\Staff\Models;

use App\Domain\Audit\Concerns\Audited;
use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Staff\StaffQualificationFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $staff_profile_id
 * @property string $title
 * @property string|null $institution
 * @property int|null $year_obtained
 */
#[UseFactory(StaffQualificationFactory::class)]
class StaffQualification extends Model
{
    use Audited;
    use BelongsToTenant;

    /** @use HasFactory<StaffQualificationFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['staff_profile_id', 'title', 'institution', 'year_obtained'];
}
