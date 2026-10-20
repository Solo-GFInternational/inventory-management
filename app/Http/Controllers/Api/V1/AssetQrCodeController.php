<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Services\AssetQrCodeGenerator;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AssetQrCodeController extends Controller
{
    /**
     * Return the asset's QR code as an SVG image, ready to print on a label.
     */
    public function __invoke(Request $request, Asset $asset, AssetQrCodeGenerator $generator): Response
    {
        $size = $request->integer('size') ?: null;
        abort_if($size !== null && ($size < 100 || $size > 2000), 422, 'The size must be between 100 and 2000 pixels.');

        $disposition = $request->boolean('download') ? 'attachment' : 'inline';

        return response($generator->svg($asset, $size), 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => "{$disposition}; filename=\"{$asset->asset_tag}.svg\"",
        ]);
    }
}
