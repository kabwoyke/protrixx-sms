<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Models;

use App\Domain\Audit\Concerns\Audited;
use App\Support\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Database\Factories\Assessment\GradingSchemeFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * One version of a school's grading scheme. Anything graded stores this row's id, never "the
 * current scheme": a published row never changes.
 *
 * @property string $id
 * @property string $family_id the versions of one scheme share it
 * @property int $version
 * @property string $name
 * @property string $template_id
 * @property array<string, mixed> $definition the scheme in grading-spec format
 * @property CarbonImmutable|null $published_at
 * @property string|null $published_by_user_id
 */
#[UseFactory(GradingSchemeFactory::class)]
class GradingScheme extends Model
{
    use Audited;
    use BelongsToTenant;

    /** @use HasFactory<GradingSchemeFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['family_id', 'version', 'name', 'template_id', 'definition', 'published_at', 'published_by_user_id'];

    protected static function booted(): void
    {
        $frozen = static function (self $scheme): void {
            if ($scheme->getRawOriginal('published_at') !== null) {
                throw new LogicException('A published grading scheme cannot be changed.');
            }
        };

        static::updating($frozen);
        static::deleting($frozen);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['version' => 'integer', 'definition' => 'array', 'published_at' => 'immutable_datetime'];
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null;
    }
}
