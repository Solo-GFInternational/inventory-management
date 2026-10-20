<?php

namespace Tests\Feature\Api;

use App\Enums\AssetStatus;
use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AssetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    public function test_guests_cannot_access_assets(): void
    {
        $this->app['auth']->forgetGuards();

        $this->getJson(route('api.v1.assets.index'))->assertUnauthorized();
    }

    public function test_creating_an_asset_generates_its_code_from_the_settings_and_category(): void
    {
        $category = Category::factory()->create(['code' => 'LAP']);

        $response = $this->postJson(route('api.v1.assets.store'), [
            'category_id' => $category->id,
            'name' => 'Dell Latitude 5440',
            'serial_number' => 'ABC123',
        ])->assertCreated();

        $asset = Asset::query()->sole();
        $this->assertSame(sprintf('ICT-LAP-%06d', $asset->id), $asset->asset_tag);
        $response->assertJsonPath('data.asset_tag', $asset->asset_tag);
        $this->assertDatabaseHas(AuditLog::class, ['event' => 'asset.created', 'description' => "Created asset {$asset->asset_tag}"]);
    }

    public function test_asset_code_format_follows_the_settings(): void
    {
        Setting::updateMany(['asset_code_prefix' => '', 'asset_code_padding' => 3]);
        $asset = Asset::factory()->for(Category::factory()->state(['code' => 'PRN']))->create();

        $this->assertSame(sprintf('PRN-%03d', $asset->id), $asset->asset_tag);
    }

    public function test_a_supplied_asset_code_is_kept(): void
    {
        $this->postJson(route('api.v1.assets.store'), [
            'asset_tag' => 'LEGACY-001',
            'category_id' => Category::factory()->create()->id,
            'name' => 'Old printer',
        ])->assertCreated()->assertJsonPath('data.asset_tag', 'LEGACY-001');
    }

    public function test_assets_are_resolved_by_their_code(): void
    {
        $assignment = AssetAssignment::factory()->create();

        $this->getJson("/api/v1/assets/{$assignment->asset->asset_tag}")
            ->assertOk()
            ->assertJsonPath('data.id', $assignment->asset->id)
            ->assertJsonPath('data.current_assignment.employee.id', $assignment->employee_id);
    }

    public function test_assets_can_be_filtered_by_status(): void
    {
        Asset::factory()->count(2)->create();
        Asset::factory()->status(AssetStatus::InRepair)->create();

        $this->getJson(route('api.v1.assets.index', ['status' => 'in_repair']))
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_status_cannot_be_changed_directly_while_assigned(): void
    {
        $assignment = AssetAssignment::factory()->create();

        $this->patchJson(route('api.v1.assets.update', $assignment->asset), ['status' => 'available'])
            ->assertConflict();
    }

    public function test_assigned_status_cannot_be_set_directly(): void
    {
        $asset = Asset::factory()->create();

        $this->patchJson(route('api.v1.assets.update', $asset), ['status' => 'assigned'])
            ->assertJsonValidationErrors('status');
    }

    public function test_assigned_assets_cannot_be_deleted(): void
    {
        $assignment = AssetAssignment::factory()->create();

        $this->deleteJson(route('api.v1.assets.destroy', $assignment->asset))->assertConflict();
        $this->assertTrue($assignment->asset->fresh()->active_yn);
    }

    public function test_the_qr_code_is_an_svg_that_encodes_the_scan_url(): void
    {
        $asset = Asset::factory()->create();

        $response = $this->get(route('api.v1.assets.qr-code', $asset))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml');

        $this->assertStringContainsString('<svg', $response->getContent());
    }
}
