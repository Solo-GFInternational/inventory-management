<?php

namespace Tests\Feature\Web;

use App\Enums\AssetStatus;
use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\Category;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssetPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_the_dashboard_renders(): void
    {
        AssetAssignment::factory()->create(['expected_return_at' => now()->subWeek()]);

        $this->get(route('dashboard'))->assertOk()->assertSee('Overdue returns');
    }

    public function test_the_inventory_list_can_be_filtered(): void
    {
        $laptop = Asset::factory()->create(['name' => 'ThinkPad T14']);
        $printer = Asset::factory()->status(AssetStatus::InRepair)->create(['name' => 'LaserJet']);

        $this->get(route('assets.index', ['status' => 'in_repair']))
            ->assertOk()
            ->assertSee($printer->asset_tag)
            ->assertDontSee($laptop->asset_tag);
    }

    public function test_an_item_can_be_added_with_specifications(): void
    {
        $category = Category::factory()->create(['code' => 'SIM']);

        $response = $this->post(route('assets.store'), [
            'name' => 'Corporate SIM',
            'category_id' => $category->id,
            'spec_keys' => ['Phone number', 'ICCID', ''],
            'spec_values' => ['+1 555 0100', '8901', ''],
        ]);

        $asset = Asset::query()->sole();
        $response->assertRedirect(route('assets.show', $asset));
        $this->assertSame(['Phone number' => '+1 555 0100', 'ICCID' => '8901'], $asset->specifications);
        $this->assertStringStartsWith('ICT-SIM-', $asset->asset_tag);
    }

    public function test_the_item_page_shows_its_holder_and_qr_code(): void
    {
        $assignment = AssetAssignment::factory()->create();

        $this->get(route('assets.show', $assignment->asset))
            ->assertOk()
            ->assertSee($assignment->employee->name)
            ->assertSee(route('assets.qr-code', $assignment->asset))
            ->assertSee('Return');
    }

    public function test_the_label_page_embeds_the_qr_svg_and_code(): void
    {
        $asset = Asset::factory()->create();

        $this->get(route('assets.label', $asset))
            ->assertOk()
            ->assertSee('<svg', false)
            ->assertSee($asset->asset_tag);
    }

    public function test_an_item_can_be_assigned_and_returned_from_its_page(): void
    {
        $asset = Asset::factory()->create();
        $employee = Employee::factory()->create();

        $this->post(route('assets.assign', $asset), ['employee_id' => $employee->id])
            ->assertRedirect(route('assets.show', $asset))
            ->assertSessionHas('status');
        $this->assertSame(AssetStatus::Assigned, $asset->fresh()->status);

        $this->delete(route('assets.return', $asset), ['condition' => 'good', 'status' => 'available'])
            ->assertRedirect(route('assets.show', $asset));
        $this->assertSame(AssetStatus::Available, $asset->fresh()->status);
    }

    public function test_assigning_an_unavailable_item_shows_an_error_on_the_page(): void
    {
        $assignment = AssetAssignment::factory()->create();

        $this->from(route('assets.show', $assignment->asset))
            ->post(route('assets.assign', $assignment->asset), ['employee_id' => Employee::factory()->create()->id])
            ->assertRedirect(route('assets.show', $assignment->asset))
            ->assertSessionHasErrors('assignment');
    }

    public function test_the_status_of_an_assigned_item_is_not_changed_by_editing_it(): void
    {
        $assignment = AssetAssignment::factory()->create();

        $this->put(route('assets.update', $assignment->asset), [
            'asset_tag' => $assignment->asset->asset_tag,
            'name' => 'Renamed',
            'category_id' => $assignment->asset->category_id,
            'status' => 'available',
        ])->assertRedirect();

        $asset = $assignment->asset->fresh();
        $this->assertSame('Renamed', $asset->name);
        $this->assertSame(AssetStatus::Assigned, $asset->status);
    }

    public function test_the_employee_page_lists_what_they_hold(): void
    {
        $assignment = AssetAssignment::factory()->create();

        $this->get(route('employees.show', $assignment->employee))
            ->assertOk()
            ->assertSee($assignment->asset->asset_tag);
    }
}
