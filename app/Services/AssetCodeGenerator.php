<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\Setting;

class AssetCodeGenerator
{
    /**
     * Build the human-readable code printed beneath an asset's QR code, e.g. "ICT-LAP-000042".
     *
     * The format is driven by the "asset_code_prefix" and "asset_code_padding" settings.
     */
    public function generate(Asset $asset): string
    {
        $segments = array_filter([
            Setting::get('asset_code_prefix'),
            $asset->category->code,
            str_pad((string) $asset->getKey(), (int) Setting::get('asset_code_padding', 6), '0', STR_PAD_LEFT),
        ], 'filled');

        return strtoupper(implode('-', $segments));
    }
}
