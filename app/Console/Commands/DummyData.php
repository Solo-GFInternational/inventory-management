<?php

namespace App\Console\Commands;

use App\Enums\AssetStatus;
use App\Enums\UserRole;
use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\Category;
use App\Models\Employee;
use App\Models\LookupType;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\DummyDataSeeder;
use Database\Seeders\LookupTypeSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

#[Signature('app:dummy-data {--force : Skip the confirmation prompt (credentials are still required)}')]
#[Description('Wipe the database, re-run the base seeders and fill it with dummy data')]
class DummyData extends Command
{
    private const MAX_ATTEMPTS = 3;

    /**
     * Base seeders the app needs to work. StockIssuedSeeder (the spreadsheet import) is left out.
     *
     * @var list<class-string>
     */
    private const BASE_SEEDERS = [
        LookupTypeSeeder::class,
        CategorySeeder::class,
    ];

    public function handle(): int
    {
        if (app()->environment('production')) {
            $this->error('Refusing to run in production: this command wipes the database.');

            return self::FAILURE;
        }

        if (blank(config('inventory.dummy_data_password'))) {
            $this->error('DUMMY_DATA_PASSWORD is not set. Add it to .env before running this command.');

            return self::FAILURE;
        }

        if (! $this->authenticate()) {
            $this->error('Too many failed attempts. Aborting.');

            return self::FAILURE;
        }

        $database = DB::connection()->getDatabaseName();

        if (! $this->option('force') && ! $this->confirm("This will WIPE the database [{$database}] and fill it with dummy data. Continue?", false)) {
            $this->info('Cancelled. Nothing was changed.');

            return self::FAILURE;
        }

        $this->call('migrate:fresh', ['--force' => true]);

        foreach ([...self::BASE_SEEDERS, DummyDataSeeder::class] as $seeder) {
            $this->call('db:seed', ['--class' => $seeder, '--force' => true]);
        }

        $this->printSummary($database);

        return self::SUCCESS;
    }

    /**
     * Ask for an administrator's email and password, allowing three attempts.
     */
    private function authenticate(): bool
    {
        $hasUsers = Schema::hasTable('security.users') && User::query()->exists();

        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
            $email = trim((string) $this->ask('Email'));
            $password = (string) $this->secret('Password');

            if ($hasUsers ? $this->isAdministrator($email, $password) : $this->isCoreAccount($email, $password)) {
                return true;
            }

            $this->error($hasUsers
                ? 'Those credentials do not match an active administrator account.'
                : 'The database has no users yet: use one of the core account emails and DUMMY_DATA_PASSWORD.');
        }

        return false;
    }

    /**
     * Check the credentials the same way the login page does, then require the admin role.
     */
    private function isAdministrator(string $email, string $password): bool
    {
        if (! Auth::validate(['email' => $email, 'password' => $password, 'active_yn' => true])) {
            return false;
        }

        return (bool) User::query()->where('email', $email)->first()?->isAdmin();
    }

    /**
     * With no users to check against, accept a core account email with DUMMY_DATA_PASSWORD.
     */
    private function isCoreAccount(string $email, string $password): bool
    {
        return array_key_exists(strtolower($email), DummyDataSeeder::CORE_ACCOUNTS)
            && hash_equals((string) config('inventory.dummy_data_password'), $password);
    }

    private function printSummary(string $database): void
    {
        $this->newLine();
        $this->info("Dummy data created in [{$database}].");

        $this->table(['Record', 'Count'], [
            ['Users', User::query()->count()],
            ['Employees', Employee::query()->count()],
            ['Categories', Category::query()->count()],
            ['Departments (ref.types)', LookupType::query()->where('type_group', 'department')->count()],
            ['Locations (ref.types)', LookupType::query()->where('type_group', 'location')->count()],
            ['Assets', Asset::query()->count()],
            ['  handed over (assigned)', Asset::query()->where('status', AssetStatus::Assigned)->count()],
            ['  in stock (available)', Asset::query()->where('status', AssetStatus::Available)->count()],
            ['Open assignments', AssetAssignment::query()->whereNull('returned_at')->count()],
        ]);

        $demoEmails = array_map(DummyDataSeeder::demoEmail(...), UserRole::cases());

        $this->table(['Login', 'Name', 'Role'], User::query()
            ->whereIn('email', [...array_keys(DummyDataSeeder::CORE_ACCOUNTS), ...$demoEmails])
            ->orderBy('id')
            ->get()
            ->map(fn (User $user) => [$user->email, $user->name, $user->role->label()])
            ->all());

        $this->line('Password: the value of DUMMY_DATA_PASSWORD in .env.');
    }
}
