<?php

declare(strict_types=1);

namespace App\Domain\Classes\Models;

use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Classes\StreamFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $tenant_id
 * @property string $name
 */
#[UseFactory(StreamFactory::class)]
class Stream extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<StreamFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['name'];
}
