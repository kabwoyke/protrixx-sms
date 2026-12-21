<?php

declare(strict_types=1);

namespace App\Domain\Curriculum\Models;

use App\Domain\Audit\Concerns\Audited;
use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Curriculum\SubjectFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A subject or learning area this school teaches at one level band.
 *
 * @property string $id
 * @property string $curriculum
 * @property string $band
 * @property string $name
 * @property string|null $catalogue_subject_id null for the school's own subject
 * @property string|null $subject_group
 * @property string|null $pathway
 * @property string|null $exam_role its part in the 8-4-4 mean grade
 * @property bool $is_active
 * @property-read CatalogueSubject|null $catalogueSubject
 */
#[UseFactory(SubjectFactory::class)]
class Subject extends Model
{
    use Audited;
    use BelongsToTenant;

    /** @use HasFactory<SubjectFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['curriculum', 'band', 'name', 'catalogue_subject_id', 'subject_group', 'pathway', 'is_active'];

    /** @var array<string, mixed> */
    protected $attributes = ['is_active' => true];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** @return HasMany<SubjectAllocation, $this> */
    public function allocations(): HasMany
    {
        return $this->hasMany(SubjectAllocation::class);
    }

    /** @return BelongsTo<CatalogueSubject, $this> */
    public function catalogueSubject(): BelongsTo
    {
        return $this->belongsTo(CatalogueSubject::class);
    }
}
