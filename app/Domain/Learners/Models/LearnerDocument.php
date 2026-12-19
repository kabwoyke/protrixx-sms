<?php

declare(strict_types=1);

namespace App\Domain\Learners\Models;

use App\Domain\Audit\Concerns\Audited;
use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Learners\LearnerDocumentFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $learner_id
 * @property string $type
 * @property string $original_name
 * @property string $path
 * @property string $mime
 * @property int $size
 */
#[UseFactory(LearnerDocumentFactory::class)]
class LearnerDocument extends Model
{
    use Audited;
    use BelongsToTenant;

    /** @use HasFactory<LearnerDocumentFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['learner_id', 'type', 'original_name', 'path', 'mime', 'size'];
}
