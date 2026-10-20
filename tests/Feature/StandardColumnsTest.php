<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StandardColumnsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Every business table, schema-qualified. audit.audit_logs is exempt: it is append-only.
     *
     * @return array<string, array{string}>
     */
    public static function businessTables(): array
    {
        return collect([
            'security.users',
            'inventory.categories',
            'inventory.employees',
            'inventory.assets',
            'inventory.asset_assignments',
            'ref.types',
            'config.settings',
        ])->mapWithKeys(fn (string $table) => [$table => [$table]])->all();
    }

    #[DataProvider('businessTables')]
    public function test_every_business_table_has_the_standard_columns(string $table): void
    {
        $this->assertTrue(
            Schema::hasColumns($table, ['active_yn', 'created_by', 'created_at', 'updated_by', 'updated_at']),
            "{$table} is missing one of the standard columns.",
        );
    }

    public function test_created_by_and_updated_by_are_stamped_with_the_signed_in_user(): void
    {
        $creator = User::factory()->create();
        $editor = User::factory()->create();

        $this->actingAs($creator);
        $asset = Asset::factory()->create();

        $this->assertSame($creator->id, $asset->created_by);
        $this->assertSame($creator->id, $asset->updated_by);

        $this->actingAs($editor);
        $asset->update(['name' => 'Renamed']);

        $this->assertSame($creator->id, $asset->fresh()->created_by);
        $this->assertSame($editor->id, $asset->fresh()->updated_by);
    }

    public function test_rows_created_without_a_signed_in_user_are_attributed_to_the_system(): void
    {
        $asset = Asset::factory()->create();

        $this->assertNull($asset->created_by);
        $this->assertTrue($asset->active_yn);
    }

    public function test_removing_an_item_deactivates_it_instead_of_deleting_it(): void
    {
        $this->actingAs(User::factory()->create());
        $asset = Asset::factory()->create();

        $this->delete(route('assets.destroy', $asset))->assertRedirect(route('assets.index'));

        $this->assertFalse($asset->fresh()->active_yn);
        $this->get(route('assets.index'))
            ->assertViewHas('assets', fn ($assets) => ! $assets->contains('id', $asset->id));
        $this->get(route('assets.index', ['include_removed' => 1]))
            ->assertViewHas('assets', fn ($assets) => $assets->contains('id', $asset->id));

        $this->patch(route('assets.restore', $asset))->assertRedirect(route('assets.show', $asset));
        $this->assertTrue($asset->fresh()->active_yn);
    }

    public function test_removed_items_cannot_be_assigned(): void
    {
        $asset = Asset::factory()->create(['active_yn' => false]);

        $this->assertFalse($asset->isAssignable());
    }
}
