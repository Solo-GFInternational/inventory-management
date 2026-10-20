<?php

namespace Tests\Feature\Web;

use App\Models\Asset;
use App\Models\User;
use App\Services\AssetQrCodeGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScanTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_qr_code_encodes_the_public_scan_url(): void
    {
        $asset = Asset::factory()->create();

        $this->assertSame(
            url("/i/{$asset->asset_tag}"),
            app(AssetQrCodeGenerator::class)->payload($asset),
        );
    }

    public function test_a_signed_in_scanner_goes_straight_to_the_item_page(): void
    {
        $asset = Asset::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('scan', $asset->asset_tag))
            ->assertRedirect(route('assets.show', $asset));
    }

    public function test_a_signed_out_scanner_signs_in_then_lands_on_the_item_page(): void
    {
        $asset = Asset::factory()->create();
        $user = User::factory()->create();

        $this->get(route('scan', strtolower($asset->asset_tag)))->assertRedirect(route('login'));

        $this->get(route('login'))->assertSee($asset->asset_tag);

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('assets.show', $asset));
    }

    public function test_unknown_codes_return_not_found(): void
    {
        $this->get(route('scan', 'NOPE-000'))->assertNotFound();
    }
}
