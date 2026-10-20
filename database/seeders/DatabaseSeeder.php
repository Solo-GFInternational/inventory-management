<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * The inventory comes from the IT team's "Stock items issued and dispatched to users"
     * spreadsheet (database/seeders/data/stock-issued.csv). Model events stay enabled:
     * they generate asset codes, populate the audit trail and stamp created_by / updated_by.
     */
    public function run(): void
    {
        $admin = User::factory()->admin()->create([
            'name' => 'System Administrator',
            'email' => 'admin@example.com',
        ]);

        Auth::setUser($admin);

        $this->call([
            LookupTypeSeeder::class,
            CategorySeeder::class,
            StockIssuedSeeder::class,
        ]);
    }
}
