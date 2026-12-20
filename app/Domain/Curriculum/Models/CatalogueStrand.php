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
 * @property string $name
 */
class CatalogueStrand extends Model
{
    use HasUlids;

    protected $table = 'catalogue_strands';

    /** @var list<string> */
    protected $fillable = ['subject_id', 'code', 'name', 'position', 'retired_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['retired_at' => 'datetime'];
    }

    /** @return HasMany<CatalogueSubStrand, $this> */
    public function subStrands(): HasMany
    {
        return $this->hasMany(CatalogueSubStrand::class, 'strand_id')->whereNull('retired_at')->orderBy('position');
    }
}
