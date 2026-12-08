<?php

namespace Tests\Feature;

use App\Enums\AssetStatus;
use App\Enums\UserRole;
use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\Employee;
use App\Models\User;
use Database\Seeders\DummyDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * The command runs migrate:fresh itself, so these tests can't use RefreshDatabase's
 * transaction. Each starts from a freshly migrated database and leaves the next
 * RefreshDatabase test to migrate again.
 */
class DummyDataCommandTest extends TestCase
{
    private const PASSWORD = 'Test-Dummy-Pass-1!';

    protected function setUp(): void
    {
        parent::setUp();

        config(['inventory.dummy_data_password' => self::PASSWORD]);
        Artisan::call('migrate:fresh', ['--force' => true]);
    }

    protected function tearDown(): void
    {
        RefreshDatabaseState::$migrated = false;

        parent::tearDown();
    }

    public function test_an_admin_can_reset_the_database_with_dummy_data(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'it.admin@example.com']);

        $this->artisan('app:dummy-data', ['--force' => true])
            ->expectsQuestion('Email', $admin->email)
            ->expectsQuestion('Password', 'password')
            ->expectsOutputToContain('solomone.tuilagivou@gfinternational.com.au')
            ->expectsOutputToContain('demo.staff@gfinternational.com.au')
            ->doesntExpectOutputToContain(self::PASSWORD)
            ->assertSuccessful();

        $this->assertDatabaseMissing(User::class, ['email' => $admin->email]);

        foreach (array_keys(DummyDataSeeder::CORE_ACCOUNTS) as $email) {
            $user = User::query()->where('email', $email)->firstOrFail();

            $this->assertSame(UserRole::Admin, $user->role);
            $this->assertTrue($user->active_yn);
            $this->assertTrue(Hash::check(self::PASSWORD, $user->password));
        }

        foreach (UserRole::cases() as $role) {
            $demo = User::query()->where('email', DummyDataSeeder::demoEmail($role))->sole();

            $this->assertSame($role, $demo->role);
            $this->assertSame("Demo {$role->label()}", $demo->name);
            $this->assertTrue(Hash::check(self::PASSWORD, $demo->password));
        }

        $this->assertSame(count(DummyDataSeeder::CORE_ACCOUNTS) + count(UserRole::cases()), User::query()->count());
        $this->assertSame(10, Asset::query()->count());
        $this->assertSame(4, Asset::query()->where('status', AssetStatus::Assigned)->count());
        $this->assertSame(6, Asset::query()->where('status', AssetStatus::Available)->count());
        $this->assertSame(4, AssetAssignment::query()->whereNull('returned_at')->count());
        $this->assertSame(4, Employee::query()->count());
        $this->assertSame(0, Asset::query()->whereNull('asset_tag')->count());

        $this->post(route('login'), ['email' => DummyDataSeeder::demoEmail(UserRole::Staff), 'password' => self::PASSWORD])
            ->assertRedirect(route('dashboard'));

        $this->get(route('assets.index'))
            ->assertOk()
            ->assertSee('Priya Narayan')
            ->assertSee('Dell P2425H');
    }

    public function test_core_credentials_are_accepted_when_there_is_no_users_table(): void
    {
        Artisan::call('db:wipe', ['--force' => true]);
        $this->assertFalse(Schema::hasTable('security.users'));

        $this->artisan('app:dummy-data')
            ->expectsQuestion('Email', 'sahil.kumar@gfinternational.com.au')
            ->expectsQuestion('Password', self::PASSWORD)
            ->expectsConfirmation('This will WIPE the database ['.config('database.connections.sqlsrv.database').'] and fill it with dummy data. Continue?', 'yes')
            ->assertSuccessful();

        $this->assertSame(10, Asset::query()->count());
    }

    public function test_three_wrong_passwords_abort_without_touching_the_database(): void
    {
        $admin = User::factory()->admin()->create();

        $this->artisan('app:dummy-data', ['--force' => true])
            ->expectsQuestion('Email', $admin->email)
            ->expectsQuestion('Password', 'wrong-1')
            ->expectsQuestion('Email', $admin->email)
            ->expectsQuestion('Password', 'wrong-2')
            ->expectsQuestion('Email', 'solomone.tuilagivou@gfinternational.com.au')
            ->expectsQuestion('Password', self::PASSWORD)
            ->expectsOutputToContain('Too many failed attempts')
            ->assertFailed();

        $this->assertModelExists($admin);
        $this->assertSame(0, Asset::query()->count());
    }

    public function test_staff_accounts_are_refused(): void
    {
        $staff = User::factory()->create();

        $this->artisan('app:dummy-data', ['--force' => true])
            ->expectsQuestion('Email', $staff->email)
            ->expectsQuestion('Password', 'password')
            ->expectsQuestion('Email', $staff->email)
            ->expectsQuestion('Password', 'password')
            ->expectsQuestion('Email', $staff->email)
            ->expectsQuestion('Password', 'password')
            ->assertFailed();

        $this->assertModelExists($staff);
    }

    public function test_declining_the_confirmation_changes_nothing(): void
    {
        $admin = User::factory()->admin()->create();

        $this->artisan('app:dummy-data')
            ->expectsQuestion('Email', $admin->email)
            ->expectsQuestion('Password', 'password')
            ->expectsConfirmation('This will WIPE the database ['.config('database.connections.sqlsrv.database').'] and fill it with dummy data. Continue?', 'no')
            ->assertFailed();

        $this->assertModelExists($admin);
        $this->assertSame(0, Asset::query()->count());
    }

    public function test_it_refuses_to_run_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('app:dummy-data', ['--force' => true])
            ->expectsOutputToContain('Refusing to run in production')
            ->assertFailed();
    }

    public function test_it_aborts_when_the_password_is_not_configured(): void
    {
        config(['inventory.dummy_data_password' => null]);

        $this->artisan('app:dummy-data', ['--force' => true])
            ->expectsOutputToContain('DUMMY_DATA_PASSWORD is not set')
            ->assertFailed();
    }
}
