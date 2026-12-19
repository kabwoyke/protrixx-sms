<?php

declare(strict_types=1);

namespace App\Domain\Learners\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

/**
 * Last admission number handed out in a scope (a year, or "all"). Read and bumped only inside a
 * transaction that locks the row (GenerateAdmissionNumber).
 *
 * @property string $scope
 * @property int $last_number
 */
class AdmissionCounter extends Model
{
    use BelongsToTenant;
    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['scope', 'last_number'];
}
