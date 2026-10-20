<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * The model side of $table->standardColumns(): casts active_yn, stamps
 * created_by / updated_by with the signed-in user, and treats active_yn as the
 * only way to remove a row (rows are deactivated, never deleted).
 *
 * @mixin Model
 */
trait HasStandardColumns
{
    public static function bootHasStandardColumns(): void
    {
        static::creating(function (Model $model) {
            $userId = Auth::id();

            $model->created_by ??= $userId;
            $model->updated_by ??= $userId;
        });

        static::updating(function (Model $model) {
            if (Auth::check() && ! $model->isDirty('updated_by')) {
                $model->updated_by = Auth::id();
            }
        });
    }

    public function initializeHasStandardColumns(): void
    {
        // The SQL Server driver returns bigint columns as strings, hence the integer casts.
        $this->mergeCasts([
            'active_yn' => 'boolean',
            'created_by' => 'integer',
            'updated_by' => 'integer',
        ]);
        $this->mergeFillable(['active_yn']);

        // Mirror the column default (1) on new, unsaved models; rows loaded from
        // the database overwrite this with their stored value.
        $this->attributes['active_yn'] ??= true;
    }

    /**
     * @param  Builder<static>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where($this->qualifyColumn('active_yn'), true);
    }

    public function isActive(): bool
    {
        return (bool) $this->active_yn;
    }

    public function deactivate(): bool
    {
        return $this->update(['active_yn' => false]);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
