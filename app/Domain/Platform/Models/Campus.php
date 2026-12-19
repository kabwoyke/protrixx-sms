<?php

declare(strict_types=1);

namespace App\Domain\Platform\Models;

use App\Domain\Audit\Concerns\Audited;
use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Platform\CampusFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[UseFactory(CampusFactory::class)]
class Campus extends Model
{
    use Audited;
    use BelongsToTenant;

    /** @use HasFactory<CampusFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['name', 'is_main'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_main' => 'boolean'];
    }
}
