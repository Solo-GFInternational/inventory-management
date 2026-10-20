<?php

namespace App\Http\Resources;

use App\Models\AssetAssignment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AssetAssignment
 */
class AssetAssignmentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'asset' => new AssetResource($this->whenLoaded('asset')),
            'employee' => new EmployeeResource($this->whenLoaded('employee')),
            'is_open' => $this->isOpen(),
            'assigned_at' => $this->assigned_at,
            'assigned_by' => $this->whenLoaded('assignedBy', fn () => $this->assignedBy?->only(['id', 'name'])),
            'expected_return_at' => $this->expected_return_at?->toDateString(),
            'condition_on_assignment' => $this->condition_on_assignment,
            'assignment_notes' => $this->assignment_notes,
            'returned_at' => $this->returned_at,
            'returned_to' => $this->whenLoaded('returnedTo', fn () => $this->returnedTo?->only(['id', 'name'])),
            'condition_on_return' => $this->condition_on_return,
            'return_notes' => $this->return_notes,
        ];
    }
}
