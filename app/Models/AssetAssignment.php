<?php

namespace App\Models;

use App\Enums\AssetCondition;
use App\Models\Concerns\HasStandardColumns;
use Database\Factories\AssetAssignmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'asset_id',
    'employee_id',
    'assigned_by',
    'assigned_at',
    'expected_return_at',
    'condition_on_assignment',
    'assignment_notes',
    'returned_to',
    'returned_at',
    'condition_on_return',
    'return_notes',
])]
class AssetAssignment extends Model
{
    /** @use HasFactory<AssetAssignmentFactory> */
    use HasFactory, HasStandardColumns;

    protected $table = 'inventory.asset_assignments';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'assigned_at' => 'datetime',
            'expected_return_at' => 'date',
            'returned_at' => 'datetime',
            'condition_on_assignment' => AssetCondition::class,
            'condition_on_return' => AssetCondition::class,
        ];
    }

    /**
     * @return BelongsTo<Asset, $this>
     */
    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * The IT staff member who handed the asset out.
     *
     * @return BelongsTo<User, $this>
     */
    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    /**
     * The IT staff member who received the asset back.
     *
     * @return BelongsTo<User, $this>
     */
    public function returnedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'returned_to');
    }

    /**
     * Whether the employee still has the item (not to be confused with active_yn).
     */
    public function isOpen(): bool
    {
        return $this->returned_at === null;
    }
}
