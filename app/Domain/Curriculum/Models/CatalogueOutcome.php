<?php

declare(strict_types=1);

namespace App\Domain\Curriculum\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

/**
 * Shared reference data: no school owns it. Written only by the catalogue loader.
 *
 * @property string $id
 * @property string $statement
 */
class CatalogueOutcome extends Model
{
    use HasUlids;

    protected $table = 'catalogue_outcomes';

    /** @var list<string> */
    protected $fillable = ['sub_strand_id', 'code', 'statement', 'position', 'retired_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['retired_at' => 'datetime'];
    }
}
