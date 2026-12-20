<?php

declare(strict_types=1);

namespace App\Domain\Curriculum\Models;

use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Curriculum\CombinationSubjectFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One subject of a combination.
 *
 * @property string $subject_id
 */
#[UseFactory(CombinationSubjectFactory::class)]
class CombinationSubject extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<CombinationSubjectFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['subject_combination_id', 'subject_id'];
}
