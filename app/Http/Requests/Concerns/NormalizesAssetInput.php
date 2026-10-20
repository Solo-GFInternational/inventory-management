<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Upper-cases the item code and folds the web form's spec_keys[] / spec_values[] rows into "specifications".
 *
 * @mixin FormRequest
 */
trait NormalizesAssetInput
{
    protected function prepareForValidation(): void
    {
        if (filled($this->input('asset_tag'))) {
            $this->merge(['asset_tag' => strtoupper(trim($this->input('asset_tag')))]);
        }

        if ($this->has('spec_keys')) {
            $specifications = collect($this->input('spec_keys', []))
                ->map(fn ($key) => trim((string) $key))
                ->combine(collect($this->input('spec_values', []))->map(fn ($value) => trim((string) $value)))
                ->filter(fn ($value, $key) => $key !== '' && $value !== '')
                ->all();

            $this->merge(['specifications' => $specifications ?: null]);
        }
    }
}
