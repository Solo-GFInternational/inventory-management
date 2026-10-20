<?php

namespace App\Http\Requests;

use App\Models\Category;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCategoryRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $category = $this->route('category');

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255', Rule::unique(Category::class, 'name')->ignore($category)],
            'code' => ['sometimes', 'required', 'string', 'max:10', 'alpha_num:ascii', 'uppercase', Rule::unique(Category::class, 'code')->ignore($category)],
            'description' => ['nullable', 'string', 'max:500'],
            'active_yn' => ['sometimes', 'boolean'],
        ];
    }
}
