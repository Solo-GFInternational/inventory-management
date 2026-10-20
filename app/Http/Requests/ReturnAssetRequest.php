<?php

namespace App\Http\Requests;

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReturnAssetRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'condition' => ['nullable', Rule::enum(AssetCondition::class)],
            'status' => ['nullable', Rule::enum(AssetStatus::class)->only(AssetStatus::returnable())],
            'notes' => ['nullable', 'string'],
        ];
    }
}
