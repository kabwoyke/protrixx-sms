<?php

declare(strict_types=1);

namespace App\Domain\Audit\Concerns;

use App\Domain\Audit\Actions\RecordAudit;
use Illuminate\Database\Eloquent\Model;

/**
 * Records created, updated and deleted rows of a model in the audit trail, with before and after
 * values for the fields that changed. Hidden attributes (passwords, tokens) and timestamps are
 * left out, and the rest is redacted by RecordAudit.
 *
 * @mixin Model
 */
trait Audited
{
    public static function bootAudited(): void
    {
        static::created(static function (self $model): void {
            app(RecordAudit::class)->handle(self::auditAction($model, 'created'), $model, null, $model->auditable($model->getAttributes()));
        });

        static::updated(static function (self $model): void {
            $after = $model->auditable($model->getChanges());

            if ($after === []) {
                return;
            }

            $before = array_intersect_key($model->auditable($model->getRawOriginal()), $after);
            app(RecordAudit::class)->handle(self::auditAction($model, 'updated'), $model, $before, $after);
        });

        static::deleted(static function (self $model): void {
            app(RecordAudit::class)->handle(self::auditAction($model, 'deleted'), $model, $model->auditable($model->getAttributes()));
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    protected function auditable(array $attributes): array
    {
        return array_diff_key($attributes, array_flip([...$this->getHidden(), 'created_at', 'updated_at', 'deleted_at', 'remember_token']));
    }

    private static function auditAction(Model $model, string $verb): string
    {
        return str(class_basename($model))->snake().'.'.$verb;
    }
}
