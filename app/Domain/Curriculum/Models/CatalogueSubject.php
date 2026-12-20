<?php

declare(strict_types=1);

namespace App\Domain\Curriculum\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Shared reference data: no school owns it. Written only by the catalogue loader.
 *
 * @property string $id
 * @property string $curriculum
 * @property string $band
 * @property string $code
 * @property string $name
 * @property string|null $subject_group
 * @property string|null $pathway
 * @property bool $is_stub
 */
class CatalogueSubject extends Model
{
    use HasUlids;

    protected $table = 'catalogue_subjects';

    /** @var list<string> */
    protected $fillable = ['curriculum', 'band', 'code', 'name', 'subject_group', 'pathway', 'version', 'source', 'is_stub', 'retired_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_stub' => 'boolean', 'retired_at' => 'datetime'];
    }

    /** @return HasMany<CatalogueStrand, $this> */
    public function strands(): HasMany
    {
        return $this->hasMany(CatalogueStrand::class, 'subject_id')->whereNull('retired_at')->orderBy('position');
    }
}
