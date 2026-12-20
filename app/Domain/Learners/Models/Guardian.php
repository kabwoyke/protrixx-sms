<?php

declare(strict_types=1);

namespace App\Domain\Learners\Models;

use App\Domain\Audit\Concerns\Audited;
use App\Support\Logging\RedactSensitiveData;
use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Learners\GuardianFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property string $id
 * @property string $name
 * @property string|null $phone
 * @property string|null $email
 * @property string $preferred_language
 */
#[UseFactory(GuardianFactory::class)]
class Guardian extends Model
{
    use Audited;
    use BelongsToTenant;

    /** @use HasFactory<GuardianFactory> */
    use HasFactory;

    use HasUlids;
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = ['name', 'phone', 'email', 'preferred_language'];

    /** @return HasMany<LearnerGuardian, $this> */
    public function learnerLinks(): HasMany
    {
        return $this->hasMany(LearnerGuardian::class);
    }

    /**
     * "name" is not a sensitive key in general (classes and roles have names too), so a guardian's
     * is masked here before it reaches the append-only audit trail.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    protected function auditable(array $attributes): array
    {
        $values = array_diff_key($attributes, array_flip([...$this->getHidden(), 'created_at', 'updated_at', 'deleted_at']));

        return array_key_exists('name', $values) ? ['name' => RedactSensitiveData::MASK] + $values : $values;
    }
}
