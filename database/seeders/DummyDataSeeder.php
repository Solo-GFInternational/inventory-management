<?php

namespace Database\Seeders;

use App\Actions\AssignAsset;
use App\Enums\AssetCondition;
use App\Enums\UserRole;
use App\Models\Asset;
use App\Models\Category;
use App\Models\Employee;
use App\Models\LookupType;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

/**
 * Demo data for "php artisan app:dummy-data": the four core admin accounts, one
 * "Demo <Role>" account per role, a few
 * employees and ten items of IT equipment, four handed over and six in stock.
 *
 * Not part of DatabaseSeeder. Expects CategorySeeder and LookupTypeSeeder to have run.
 * Hand-outs go through the real AssignAsset action, with the clock set to each issue
 * date, so the status, assignment history and audit trail match what the UI produces.
 */
class DummyDataSeeder extends Seeder
{
    /**
     * Accounts created on every run, with the admin role. Password: DUMMY_DATA_PASSWORD.
     *
     * @var array<string, string> email => name
     */
    public const CORE_ACCOUNTS = [
        'solomone.tuilagivou@gfinternational.com.au' => 'Solomone Tuilagivou',
        'sahil.kumar@gfinternational.com.au' => 'Sahil Kumar',
        'ritish.chand@gfinternational.com.au' => 'Ritish Chand',
        'adrian.anthony@gfinternational.com.au' => 'Adrian Anthony',
    ];

    /**
     * Suggestions for the asset "Location" field (ref.types group "location").
     */
    private const LOCATIONS = [
        'HQ - IT Store Room',
        'HQ - Level 1',
        'HQ - Level 2',
        'Bakery - Production Floor',
        'Distribution Centre - Warehouse',
    ];

    /**
     * People the handed-over items were issued to.
     *
     * @var list<array<string, string>>
     */
    private const EMPLOYEES = [
        ['employee_number' => 'EMP-1041', 'name' => 'Priya Narayan', 'email' => 'priya.narayan@example.com', 'phone' => '+679 330 1041', 'department' => 'Quality', 'job_title' => 'Food Safety & Quality Coordinator'],
        ['employee_number' => 'EMP-1187', 'name' => 'Josefa Ratu', 'email' => 'josefa.ratu@example.com', 'phone' => '+679 330 1187', 'department' => 'Sales', 'job_title' => 'Territory Sales Representative'],
        ['employee_number' => 'EMP-1213', 'name' => 'Ana Lewatu', 'email' => 'ana.lewatu@example.com', 'phone' => '+679 330 1213', 'department' => 'Call Centre', 'job_title' => 'Customer Service Officer'],
        ['employee_number' => 'EMP-1302', 'name' => 'Ravinesh Prasad', 'email' => 'ravinesh.prasad@example.com', 'phone' => '+679 330 1302', 'department' => 'CD - Warehouse', 'job_title' => 'Warehouse Team Leader'],
    ];

    /**
     * The equipment. "issued_to" (employee number), "issued_on" and the optional
     * "issue_notes" mark the handed-over items; the rest are in stock.
     *
     * @var list<array<string, mixed>>
     */
    private const ASSETS = [
        [
            'category' => 'LAP', 'name' => 'Dell Latitude 5450 Laptop', 'manufacturer' => 'Dell', 'model' => 'Latitude 5450',
            'serial_number' => 'DL5450-7QK2M34', 'location' => 'HQ - Level 1', 'purchased_at' => '2026-03-12', 'purchase_cost' => 2649.00,
            'specifications' => ['cpu' => 'Intel Core Ultra 5 135U', 'ram' => '16 GB', 'storage' => '512 GB SSD', 'os' => 'Windows 11 Pro'],
            'issued_to' => 'EMP-1041', 'issued_on' => '2026-03-18', 'issue_notes' => 'Issued with 65 W USB-C charger and laptop bag.',
        ],
        [
            'category' => 'PHN', 'name' => 'Samsung Galaxy A55 Smartphone', 'manufacturer' => 'Samsung', 'model' => 'SM-A556E',
            'serial_number' => 'R5CX31A8LMT', 'location' => 'HQ - Level 2', 'purchased_at' => '2026-05-06', 'purchase_cost' => 899.00,
            'specifications' => ['storage' => '128 GB', 'imei' => '356789104523871'],
            'issued_to' => 'EMP-1187', 'issued_on' => '2026-05-11',
        ],
        [
            'category' => 'HDS', 'name' => 'Jabra Evolve2 50 Headset', 'manufacturer' => 'Jabra', 'model' => 'Evolve2 50 USB-C UC Stereo',
            'serial_number' => 'JB2550-0F3A91C', 'location' => 'HQ - Level 1', 'purchased_at' => '2026-07-21', 'purchase_cost' => 389.00,
            'issued_to' => 'EMP-1213', 'issued_on' => '2026-08-04',
        ],
        [
            'category' => 'TAB', 'name' => 'Zebra TC22 Mobile Computer', 'manufacturer' => 'Zebra', 'model' => 'TC22',
            'serial_number' => '23285523019847', 'location' => 'Distribution Centre - Warehouse', 'purchased_at' => '2026-09-02', 'purchase_cost' => 1450.00,
            'specifications' => ['os' => 'Android 13', 'scanner' => 'SE4720 1D/2D imager'],
            'issued_to' => 'EMP-1302', 'issued_on' => '2026-09-15',
        ],
        [
            'category' => 'LAP', 'name' => 'Lenovo ThinkPad T14 Gen 5 Laptop', 'manufacturer' => 'Lenovo', 'model' => '21ML0035AU',
            'serial_number' => 'PF4XK7RB', 'location' => 'HQ - IT Store Room', 'purchased_at' => '2026-10-08', 'purchase_cost' => 2399.00, 'condition' => 'new',
            'specifications' => ['cpu' => 'Intel Core Ultra 7 155U', 'ram' => '32 GB', 'storage' => '1 TB SSD', 'os' => 'Windows 11 Pro'],
        ],
        [
            'category' => 'MON', 'name' => 'Dell P2425H 24" Monitor', 'manufacturer' => 'Dell', 'model' => 'P2425H',
            'serial_number' => 'CN-0J8R6K-FCC00-4B1-AX3U', 'location' => 'HQ - IT Store Room', 'purchased_at' => '2026-06-17', 'purchase_cost' => 329.00,
        ],
        [
            'category' => 'CBL', 'name' => 'Dell WD22TB4 Thunderbolt Docking Station', 'manufacturer' => 'Dell', 'model' => 'WD22TB4',
            'serial_number' => 'CN-0R6RV1-FCC00-3C7-0912', 'location' => 'HQ - IT Store Room', 'purchased_at' => '2026-06-17', 'purchase_cost' => 449.00,
        ],
        [
            'category' => 'PRN', 'name' => 'Zebra DS2208 Barcode Scanner', 'manufacturer' => 'Zebra', 'model' => 'DS2208-SR',
            'serial_number' => 'S23104520031207', 'location' => 'HQ - IT Store Room', 'purchased_at' => '2026-04-22', 'purchase_cost' => 219.00,
        ],
        [
            'category' => 'PRN', 'name' => 'Zebra ZD421 Label Printer', 'manufacturer' => 'Zebra', 'model' => 'ZD4A042-D0PM00EZ',
            'serial_number' => 'D2J232601458', 'location' => 'Bakery - Production Floor', 'purchased_at' => '2025-11-03', 'purchase_cost' => 785.00, 'condition' => 'fair',
            'notes' => 'Spare for the batch-labelling line. Printhead replaced in October 2026.',
        ],
        [
            'category' => 'PRN', 'name' => 'HP LaserJet Pro MFP 4101fdw Printer', 'manufacturer' => 'HP', 'model' => '2Z619F',
            'serial_number' => 'PHBQN4K1Z7', 'location' => 'HQ - IT Store Room', 'purchased_at' => '2026-02-09', 'purchase_cost' => 899.00,
        ],
    ];

    public function run(AssignAsset $assignAsset): void
    {
        $password = config('inventory.dummy_data_password');

        if (blank($password)) {
            throw new RuntimeException('DUMMY_DATA_PASSWORD is not set.');
        }

        $admins = $this->createCoreAccounts($password);
        Auth::setUser($admins->first());
        $this->createRoleDemoAccounts($password);

        foreach (self::LOCATIONS as $location) {
            LookupType::query()->firstOrCreate(['type_group' => 'location', 'type_name' => $location]);
        }

        $employees = collect(self::EMPLOYEES)->mapWithKeys(fn (array $employee) => [
            $employee['employee_number'] => Employee::query()->where('employee_number', $employee['employee_number'])->first()
                ?? Employee::factory()->create($employee),
        ]);

        $categories = Category::query()->pluck('id', 'code');

        foreach (self::ASSETS as $index => $item) {
            if (Asset::query()->where('serial_number', $item['serial_number'])->exists()) {
                continue;
            }

            $purchasedAt = Carbon::parse($item['purchased_at']);
            Carbon::setTestNow($purchasedAt->copy()->setTime(10, 0));

            $asset = Asset::factory()->create([
                'category_id' => $categories[$item['category']],
                'name' => $item['name'],
                'manufacturer' => $item['manufacturer'],
                'model' => $item['model'],
                'serial_number' => $item['serial_number'],
                'condition' => AssetCondition::from($item['condition'] ?? 'good'),
                'location' => $item['location'],
                'purchased_at' => $purchasedAt,
                'purchase_cost' => $item['purchase_cost'],
                'warranty_expires_at' => $purchasedAt->copy()->addYears(3),
                'specifications' => $item['specifications'] ?? null,
                'notes' => $item['notes'] ?? null,
            ]);

            if (isset($item['issued_to'])) {
                $issuer = $admins[$index % $admins->count()];
                Carbon::setTestNow(Carbon::parse($item['issued_on'])->setTime(9, 30));
                Auth::setUser($issuer);

                $assignAsset->handle(
                    asset: $asset,
                    employee: $employees[$item['issued_to']],
                    assignedBy: $issuer,
                    notes: $item['issue_notes'] ?? null,
                );

                Auth::setUser($admins->first());
            }
        }

        Carbon::setTestNow();
    }

    /**
     * Email of the demo account for a role, e.g. demo.staff@gfinternational.com.au.
     */
    public static function demoEmail(UserRole $role): string
    {
        return "demo.{$role->value}@gfinternational.com.au";
    }

    /**
     * @return Collection<int, User>
     */
    private function createCoreAccounts(string $password): Collection
    {
        return collect(self::CORE_ACCOUNTS)
            ->map(fn (string $name, string $email) => $this->saveAccount($email, $name, UserRole::Admin, $password))
            ->values();
    }

    /**
     * One "Demo <Role>" account per role in UserRole, holding only that role.
     */
    private function createRoleDemoAccounts(string $password): void
    {
        foreach (UserRole::cases() as $role) {
            $this->saveAccount(self::demoEmail($role), "Demo {$role->label()}", $role, $password);
        }
    }

    /**
     * Create the account, or reset an existing one, so it can sign in with the dummy-data password.
     */
    private function saveAccount(string $email, string $name, UserRole $role, string $password): User
    {
        $user = User::query()->firstOrNew(['email' => $email]);
        $user->forceFill([
            'name' => $name,
            'password' => $password,
            'role' => $role,
            'email_verified_at' => now(),
            'active_yn' => true,
        ])->save();

        return $user;
    }
}
