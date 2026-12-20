<?php

declare(strict_types=1);

namespace App\Domain\Curriculum\Models;

use App\Domain\Audit\Concerns\Audited;
use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Curriculum\SubjectCombinationFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A set of senior subjects the school offers together.
 *
 * @property string $id
 * @property string $pathway
 * @property string $name
 * @property bool $is_active
 * @property-read Collection<int, Subject> $subjects
 */
#[UseFactory(SubjectCombinationFactory::class)]
class SubjectCombination extends Model
{
    use Audited;
    use BelongsToTenant;

    /** @use HasFactory<SubjectCombinationFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['pathway', 'name', 'is_active'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /**
     * Read only: rows are written through CombinationSubject, which carries the school.
     *
     * @return BelongsToMany<Subject, $this>
     */
    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, (new CombinationSubject)->getTable(), 'subject_combination_id', 'subject_id')->orderBy('name');
    }
}
