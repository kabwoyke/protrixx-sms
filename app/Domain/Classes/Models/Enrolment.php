<?php

declare(strict_types=1);

namespace App\Domain\Classes\Models;

use App\Domain\Audit\Concerns\Audited;
use App\Domain\Learners\Models\Learner;
use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\Classes\EnrolmentFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A learner's place in one class for one academic year. One per learner per year.
 *
 * @property string $id
 * @property string $learner_id
 * @property string $class_group_id
 * @property string $academic_year_id
 * @property string $status
 * @property Carbon $started_on
 * @property Carbon|null $ended_on
 * @property-read ClassGroup $classGroup
 * @property-read Learner $learner
 */
#[UseFactory(EnrolmentFactory::class)]
class Enrolment extends Model
{
    use Audited;
    use BelongsToTenant;

    /** @use HasFactory<EnrolmentFactory> */
    use HasFactory;

    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['learner_id', 'class_group_id', 'academic_year_id', 'status', 'started_on', 'ended_on'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['started_on' => 'date', 'ended_on' => 'date'];
    }

    /** @return BelongsTo<Learner, $this> */
    public function learner(): BelongsTo
    {
        return $this->belongsTo(Learner::class);
    }

    /** @return BelongsTo<ClassGroup, $this> */
    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class);
    }
}
