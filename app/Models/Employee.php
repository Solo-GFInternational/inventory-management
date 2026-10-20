<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasStandardColumns;
use Database\Factories\EmployeeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['employee_number', 'name', 'email', 'phone', 'department', 'job_title'])]
class Employee extends Model
{
    /** @use HasFactory<EmployeeFactory> */
    use Auditable, HasFactory, HasStandardColumns;

    protected $table = 'inventory.employees';

    /**
     * Full assignment history for this employee.
     *
     * @return HasMany<AssetAssignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(AssetAssignment::class);
    }

    /**
     * Assignments for equipment the employee still holds.
     *
     * @return HasMany<AssetAssignment, $this>
     */
    public function openAssignments(): HasMany
    {
        return $this->assignments()->whereNull('returned_at');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        if (blank($term)) {
            return;
        }

        $query->where(function (Builder $query) use ($term) {
            $query->whereLike('name', "%{$term}%")
                ->orWhereLike('email', "%{$term}%")
                ->orWhereLike('employee_number', "%{$term}%")
                ->orWhereLike('department', "%{$term}%");
        });
    }
}
