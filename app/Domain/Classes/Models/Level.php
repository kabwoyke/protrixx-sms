<?php

declare(strict_types=1);

namespace App\Domain\Classes\Models;

use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Classes\LevelFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $tenant_id
 * @property string $code
 * @property string $name
 * @property string $band
 * @property int $position
 */
#[UseFactory(LevelFactory::class)]
class Level extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<LevelFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['code', 'name', 'band', 'position'];
}
