<?php

declare(strict_types=1);

namespace App\Domain\Curriculum\Models;

use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Curriculum\SelectionSubjectFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One subject of a choice.
 *
 * @property string $subject_id
 */
#[UseFactory(SelectionSubjectFactory::class)]
class SelectionSubject extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<SelectionSubjectFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['subject_selection_id', 'subject_id'];
}
