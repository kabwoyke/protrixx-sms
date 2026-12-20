<?php

declare(strict_types=1);

namespace App\Domain\Learners\Models;

use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Learners\SavedViewFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One person's named set of list filters. Holds filter choices only, never results.
 *
 * @property string $id
 * @property string $tenant_id
 * @property string $user_id
 * @property string $context
 * @property string $name
 * @property array<string, string> $filters
 */
#[UseFactory(SavedViewFactory::class)]
class SavedView extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<SavedViewFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['user_id', 'context', 'name', 'filters'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['filters' => 'array'];
    }
}
