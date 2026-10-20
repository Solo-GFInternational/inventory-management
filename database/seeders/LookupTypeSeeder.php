<?php

namespace Database\Seeders;

use App\Models\LookupType;
use Database\Seeders\Support\StockIssuedSheet;
use Illuminate\Database\Seeder;

class LookupTypeSeeder extends Seeder
{
    /**
     * Reference options, by dropdown group. Departments are the ones named in the
     * "Stock items issued" spreadsheet, with spelling and case variants merged
     * (see department / department_raw in database/seeders/data/stock-issued.csv).
     */
    public function run(): void
    {
        foreach (StockIssuedSheet::departments() as $department) {
            LookupType::query()->firstOrCreate(['type_group' => 'department', 'type_name' => $department]);
        }
    }
}
