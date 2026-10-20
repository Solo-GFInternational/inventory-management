<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Records create, update and delete events for the model in the audit trail.
 *
 * @mixin Model
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function (Model $model) {
            AuditLog::record(
                event: $model->auditEventName('created'),
                description: "Created {$model->auditLabel()}",
                subject: $model,
                newValues: $model->auditableValues($model->getAttributes()),
            );
        });

        static::updated(function (Model $model) {
            $changes = $model->auditableValues($model->getChanges());

            if ($changes === []) {
                return;
            }

            AuditLog::record(
                event: $model->auditEventName('updated'),
                description: "Updated {$model->auditLabel()}",
                subject: $model,
                oldValues: array_intersect_key($model->auditableValues($model->getPrevious()), $changes),
                newValues: $changes,
            );
        });

        static::deleted(function (Model $model) {
            AuditLog::record(
                event: $model->auditEventName('deleted'),
                description: "Deleted {$model->auditLabel()}",
                subject: $model,
            );
        });
    }

    /**
     * @return MorphMany<AuditLog, $this>
     */
    public function auditLogs(): MorphMany
    {
        return $this->morphMany(AuditLog::class, 'auditable')->latest('created_at');
    }

    /**
     * Human-readable name of this record used in audit descriptions.
     */
    public function auditLabel(): string
    {
        return str(class_basename($this))->snake(' ')->append(' "', $this->name ?? "#{$this->getKey()}", '"')->toString();
    }

    protected function auditEventName(string $action): string
    {
        return str(class_basename($this))->snake()->append('.', $action)->toString();
    }

    /**
     * Strip hidden and bookkeeping attributes from a set of values.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    protected function auditableValues(array $values): array
    {
        $excluded = [...$this->getHidden(), 'id', 'created_at', 'updated_at', 'created_by', 'updated_by', 'remember_token'];

        return array_diff_key($values, array_flip($excluded));
    }
}
