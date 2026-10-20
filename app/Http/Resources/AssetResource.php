<?php

namespace App\Http\Resources;

use App\Models\Asset;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Asset
 */
class AssetResource extends JsonResource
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
            'asset_tag' => $this->asset_tag,
            'name' => $this->name,
            'category' => new CategoryResource($this->whenLoaded('category')),
            'manufacturer' => $this->manufacturer,
            'model' => $this->model,
            'serial_number' => $this->serial_number,
            'status' => $this->status,
            'condition' => $this->condition,
            'location' => $this->location,
            'purchased_at' => $this->purchased_at?->toDateString(),
            'purchase_cost' => $this->purchase_cost,
            'warranty_expires_at' => $this->warranty_expires_at?->toDateString(),
            'specifications' => $this->specifications,
            'notes' => $this->notes,
            'active_yn' => $this->active_yn,
            'current_assignment' => new AssetAssignmentResource($this->whenLoaded('currentAssignment')),
            'qr_code_url' => route('api.v1.assets.qr-code', $this->resource),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
