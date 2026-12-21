<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Models;

use App\Domain\Audit\Concerns\Audited;
use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Assessment\CommentBankEntryFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A sentence the school's teachers can reuse, in English, Kiswahili or both.
 *
 * @property string $id
 * @property string|null $text_en
 * @property string|null $text_sw
 */
#[UseFactory(CommentBankEntryFactory::class)]
class CommentBankEntry extends Model
{
    use Audited;
    use BelongsToTenant;

    /** @use HasFactory<CommentBankEntryFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['text_en', 'text_sw'];
}
