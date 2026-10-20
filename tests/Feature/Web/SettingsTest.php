<?php

namespace Tests\Feature\Web;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_cannot_reach_settings(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('settings.edit'))->assertForbidden();
        $this->get(route('settings.users.index'))->assertForbidden();
        $this->get(route('settings.audit.index'))->assertForbidden();
    }

    public function test_admins_see_every_settings_tab(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('settings.edit'))->assertOk();
        $this->get(route('settings.users.index'))->assertOk();
        $this->get(route('settings.categories.index'))->assertOk();
        $this->get(route('settings.audit.index'))->assertOk();
    }

    public function test_saving_settings_records_what_changed_in_the_audit_trail(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put(route('settings.update'), [
            'organization_name' => 'Acme Ltd',
            'it_support_email' => 'it@example.com',
            'asset_code_prefix' => 'acme',
            'asset_code_padding' => 5,
            'default_loan_days' => '',
        ])->assertRedirect(route('settings.edit'));

        $this->assertSame('ACME', Setting::get('asset_code_prefix'));
        $this->assertSame(5, Setting::get('asset_code_padding'));

        $entry = AuditLog::query()->where('event', 'settings.updated')->sole();
        $this->assertSame($admin->id, $entry->user_id);
        $this->assertSame('ICT', $entry->old_values['asset_code_prefix']);
        $this->assertSame('ACME', $entry->new_values['asset_code_prefix']);
    }

    public function test_admins_can_create_users(): void
    {
        $this->actingAs(User::factory()->admin()->create())->post(route('settings.users.store'), [
            'name' => 'New Tech',
            'email' => 'tech@example.com',
            'role' => UserRole::Staff->value,
            'password' => 'a-strong-password',
            'password_confirmation' => 'a-strong-password',
        ])->assertRedirect(route('settings.users.index'));

        $this->assertDatabaseHas(User::class, ['email' => 'tech@example.com', 'role' => 'staff']);
        $this->assertDatabaseHas(AuditLog::class, ['event' => 'user.created']);
    }

    public function test_deactivating_a_user_blocks_them_and_revokes_their_tokens(): void
    {
        $user = User::factory()->create();
        $user->createToken('phone');

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('settings.users.destroy', $user))
            ->assertRedirect(route('settings.users.index'));

        $this->assertFalse($user->fresh()->active_yn);
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_admins_cannot_deactivate_or_demote_themselves(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $this->delete(route('settings.users.destroy', $admin))->assertForbidden();

        $this->put(route('settings.users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => UserRole::Staff->value,
            'active_yn' => 0,
        ])->assertRedirect();

        $admin->refresh();
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue($admin->active_yn);
    }

    public function test_the_audit_trail_can_be_filtered_by_event(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        AuditLog::record('asset.assigned', 'Assigned asset ICT-LAP-000001 to Jane');
        AuditLog::record('auth.login', 'Someone signed in');

        $this->get(route('settings.audit.index', ['event' => 'asset.assigned']))
            ->assertOk()
            ->assertSee('Assigned asset ICT-LAP-000001 to Jane')
            ->assertDontSee('Someone signed in');
    }
}
