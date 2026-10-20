<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ScanController extends Controller
{
    /**
     * Landing URL encoded in every QR code: sends the scanner to the item's page,
     * via the sign-in page (and straight back afterwards) when they are signed out.
     */
    public function __invoke(Request $request, string $code): RedirectResponse
    {
        $asset = Asset::query()->where('asset_tag', strtoupper($code))->firstOrFail();
        $destination = route('assets.show', $asset);

        if ($request->user()) {
            return redirect($destination);
        }

        $request->session()->put('url.intended', $destination);
        $request->session()->put('scanned_code', $asset->asset_tag);

        return redirect()->route('login');
    }
}
