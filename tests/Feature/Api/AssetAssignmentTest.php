<?php

namespace Tests\Feature\Api;

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AssetAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        Sanctum::actingAs($this->user);
    }

    public function test_an_available_asset_can_be_assigned_to_an_employee(): void
    {
        $asset = Asset::factory()->create();
        $employee = Employee::factory()->create();

        $this->postJson(route('api.v1.assets.assign', $asset), [
            'employee_id' => $employee->id,
            'expected_return_at' => now()->addMonth()->toDateString(),
            'notes' => 'Onboarding kit',
        ])
            ->assertCreated()
            ->assertJsonPath('data.employee.id', $employee->id)
            ->assertJsonPath('data.assigned_by.id', $this->user->id)
            ->assertJsonPath('data.is_open', true);

        $this->assertSame(AssetStatus::Assigned, $asset->fresh()->status);
        $this->assertDatabaseHas(AuditLog::class, [
            'event' => 'asset.assigned',
            'auditable_id' => $asset->id,
            'user_id' => $this->user->id,
        ]);
    }

    public function test_an_asset_that_is_already_assigned_cannot_be_assigned_again(): void
    {
        $assignment = AssetAssignment::factory()->create();

        $this->postJson(route('api.v1.assets.assign', $assignment->asset), [
            'employee_id' => Employee::factory()->create()->id,
        ])->assertConflict();

        $this->assertSame(1, $assignment->asset->assignments()->count());
    }

    public function test_assets_cannot_be_assigned_to_inactive_employees(): void
    {
        $asset = Asset::factory()->create();

        $this->postJson(route('api.v1.assets.assign', $asset), [
            'employee_id' => Employee::factory()->inactive()->create()->id,
        ])->assertConflict();

        $this->assertSame(AssetStatus::Available, $asset->fresh()->status);
    }

    public function test_an_assigned_asset_can_be_returned_to_the_company(): void
    {
        $assignment = AssetAssignment::factory()->create();

        $this->postJson(route('api.v1.assets.return', $assignment->asset), [
            'condition' => AssetCondition::Damaged->value,
            'status' => AssetStatus::InRepair->value,
            'notes' => 'Cracked screen',
        ])
            ->assertOk()
            ->assertJsonPath('data.is_open', false)
            ->assertJsonPath('data.returned_to.id', $this->user->id)
            ->assertJsonPath('data.condition_on_return', 'damaged');

        $asset = $assignment->asset->fresh();
        $this->assertSame(AssetStatus::InRepair, $asset->status);
        $this->assertSame(AssetCondition::Damaged, $asset->condition);
        $this->assertTrue(AuditLog::query()->where('event', 'asset.returned')->exists());
    }

    public function test_returning_an_asset_defaults_to_available(): void
    {
        $assignment = AssetAssignment::factory()->create();

        $this->postJson(route('api.v1.assets.return', $assignment->asset))->assertOk();

        $this->assertSame(AssetStatus::Available, $assignment->asset->fresh()->status);
    }

    public function test_an_asset_that_is_not_assigned_cannot_be_returned(): void
    {
        $asset = Asset::factory()->create();

        $this->postJson(route('api.v1.assets.return', $asset))->assertConflict();
    }

    public function test_assignment_history_is_listed_newest_first(): void
    {
        $asset = Asset::factory()->create();
        AssetAssignment::factory()->returned()->for($asset)->create(['assigned_at' => now()->subMonths(3)]);
        $latest = AssetAssignment::factory()->for($asset)->create(['assigned_at' => now()->subDay()]);

        $this->getJson(route('api.v1.assets.assignments.index', $asset))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $latest->id);
    }
}
