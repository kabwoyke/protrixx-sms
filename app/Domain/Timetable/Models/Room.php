<?php

declare(strict_types=1);

namespace App\Domain\Timetable\Models;

use App\Domain\Audit\Concerns\Audited;
use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Timetable\RoomFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $name
 * @property bool $is_active
 */
#[UseFactory(RoomFactory::class)]
class Room extends Model
{
    use Audited;
    use BelongsToTenant;

    /** @use HasFactory<RoomFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['name', 'is_active'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** @var array<string, mixed> */
    protected $attributes = ['is_active' => true];
}
