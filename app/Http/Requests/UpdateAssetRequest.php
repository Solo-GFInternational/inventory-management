<?php

namespace App\Http\Requests;

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Http\Requests\Concerns\NormalizesAssetInput;
use App\Models\Asset;
use App\Models\Category;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAssetRequest extends FormRequest
{
    use NormalizesAssetInput;

    /**
     * Get the validation rules that apply to the request.
     *
     * Status changes to/from "assigned" go through the assign and return endpoints.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $asset = $this->route('asset');

        return [
            'asset_tag' => ['sometimes', 'required', 'string', 'max:50', Rule::unique(Asset::class, 'asset_tag')->ignore($asset)],
            'category_id' => ['sometimes', 'required', 'integer', Rule::exists(Category::class, 'id')],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'manufacturer' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'serial_number' => ['nullable', 'string', 'max:255', Rule::unique(Asset::class, 'serial_number')->ignore($asset)],
            'status' => ['sometimes', Rule::enum(AssetStatus::class)->only(AssetStatus::manuallySettable())],
            'condition' => ['sometimes', Rule::enum(AssetCondition::class)],
            'location' => ['nullable', 'string', 'max:255'],
            'purchased_at' => ['nullable', 'date'],
            'purchase_cost' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'warranty_expires_at' => ['nullable', 'date'],
            'specifications' => ['nullable', 'array'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
