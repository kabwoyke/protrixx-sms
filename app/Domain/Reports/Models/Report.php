<?php

declare(strict_types=1);

namespace App\Domain\Reports\Models;

use App\Domain\Learners\Models\Learner;
use App\Domain\Reports\ReportStatus;
use App\Support\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Database\Factories\Reports\ReportFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One learner's report card. `snapshot` is everything it prints about the learner.
 *
 * @property string $id
 * @property string $tenant_id
 * @property string $report_run_id
 * @property string $learner_id
 * @property array<string, mixed> $snapshot
 * @property ReportStatus $status
 * @property string|null $head_remark
 * @property CarbonImmutable|null $signed_at
 * @property string|null $signature_path
 * @property string|null $stamp_path
 * @property CarbonImmutable|null $published_at
 * @property string|null $render_status pending, done or failed
 * @property string|null $file_path
 * @property-read ReportRun $run
 * @property-read Learner $learner
 */
#[UseFactory(ReportFactory::class)]
class Report extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<ReportFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['report_run_id', 'learner_id', 'snapshot', 'status', 'head_remark', 'signed_by_user_id', 'signed_at', 'signature_path', 'stamp_path', 'published_at', 'render_status', 'file_path'];

    /** @var array<string, mixed> */
    protected $attributes = ['status' => 'draft'];

    /** @return BelongsTo<ReportRun, $this> */
    public function run(): BelongsTo
    {
        return $this->belongsTo(ReportRun::class, 'report_run_id');
    }

    /** @return BelongsTo<Learner, $this> */
    public function learner(): BelongsTo
    {
        return $this->belongsTo(Learner::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['snapshot' => 'array', 'status' => ReportStatus::class, 'signed_at' => 'immutable_datetime', 'published_at' => 'immutable_datetime'];
    }
}
