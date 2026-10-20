<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('manage-settings');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'organization_name' => ['required', 'string', 'max:255'],
            'it_support_email' => ['nullable', 'email', 'max:255'],
            'asset_code_prefix' => ['nullable', 'string', 'max:10', 'alpha_num:ascii'],
            'asset_code_padding' => ['required', 'integer', 'between:3,10'],
            'default_loan_days' => ['nullable', 'integer', 'between:1,3650'],
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        if ($this->filled('asset_code_prefix')) {
            $this->merge(['asset_code_prefix' => strtoupper($this->input('asset_code_prefix'))]);
        }
    }
}
