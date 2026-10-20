<?php

namespace App\Services;

use App\Models\Asset;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class AssetQrCodeGenerator
{
    /**
     * The value encoded in the asset's QR code.
     */
    public function payload(Asset $asset): string
    {
        return str_replace('{tag}', rawurlencode($asset->asset_tag), config('inventory.scan_url'));
    }

    /**
     * Render the asset's QR code as an SVG document.
     */
    public function svg(Asset $asset, ?int $size = null): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle($size ?? config('inventory.qr_size')),
            new SvgImageBackEnd,
        );

        return (new Writer($renderer))->writeString($this->payload($asset));
    }
}
