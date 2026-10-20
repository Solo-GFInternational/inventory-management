<?php

namespace Database\Seeders;

use App\Actions\AssignAsset;
use App\Actions\ReturnAsset;
use App\Enums\AssetCondition;
use App\Enums\UserRole;
use App\Models\Asset;
use App\Models\Category;
use App\Models\Employee;
use App\Models\User;
use Database\Seeders\Support\StockIssuedSheet;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Imports the "Stock items issued and dispatched to users" spreadsheet: every unit
 * becomes an asset, every row an assignment from the IT staff member who gave it
 * ("Given By") to the person who took it ("Taken By").
 *
 * Rows are replayed in date order through the real AssignAsset / ReturnAsset
 * actions, with the clock set to each row's date and the issuer signed in, so
 * assigned_at, created_at, created_by and the audit trail all reflect the
 * spreadsheet rather than the moment the seeder ran.
 */
class StockIssuedSeeder extends Seeder
{
    /** @var array<string, User> */
    private array $staff = [];

    /** @var array<string, Employee> */
    private array $employees = [];

    /** @var Collection<string, int> */
    private Collection $categories;

    public function run(AssignAsset $assignAsset, ReturnAsset $returnAsset): void
    {
        $rows = StockIssuedSheet::rows()->sortBy([['issued_on', 'asc'], [fn ($row) => (int) $row['sheet_row'], 'asc']]);

        $this->categories = Category::query()->pluck('id', 'code');
        $this->createStaffAccounts();
        $latestDepartments = $rows->groupBy('recipient')->map(fn (Collection $group) => $group->last()['department'] ?: null);

        foreach ($rows as $row) {
            $issuedAt = Carbon::parse($row['issued_on'])->setTime(9, 0);
            $issuer = $this->staff[$row['issued_by']];

            Carbon::setTestNow($issuedAt);
            Auth::setUser($issuer);

            $employee = $this->employee($row['recipient'], $latestDepartments[$row['recipient']]);

            foreach (explode('|', $row['serials']) as $serial) {
                $asset = $this->assetFor($row, $serial !== '' ? $serial : null);

                if ($asset->currentAssignment) {
                    // The same serial was issued again without a "returned" mark: it must have come back first.
                    $returnAsset->handle(
                        asset: $asset,
                        notes: "Not marked as returned in the spreadsheet; closed when it was issued to {$employee->name} (row {$row['sheet_row']}).",
                    );
                    $asset->refresh();
                }

                $asset->update(['condition' => AssetCondition::from($row['condition'])]);

                $assignAsset->handle(
                    asset: $asset,
                    employee: $employee,
                    assignedBy: $issuer,
                    notes: $this->notes($row),
                );

                if ($row['returned'] === 'Y') {
                    $returnAsset->handle(
                        asset: $asset->refresh(),
                        notes: 'Marked "returned" in the spreadsheet; the return date was not recorded.',
                    );
                }
            }
        }

        Carbon::setTestNow();
    }

    /**
     * One account per "Given By" name. Emails are placeholders until the real ones are entered.
     */
    private function createStaffAccounts(): void
    {
        foreach (StockIssuedSheet::issuers() as $name) {
            $this->staff[$name] = User::query()->firstOrCreate(
                ['email' => Str::slug($name, '.').'@example.com'],
                ['name' => $name, 'password' => 'password', 'role' => UserRole::Staff],
            );
        }
    }

    private function employee(string $name, ?string $department): Employee
    {
        return $this->employees[$name] ??= Employee::query()->create([
            'name' => $name,
            'department' => $department,
            'job_title' => str_ends_with($name, '(site)') ? 'Site / shared equipment' : null,
        ]);
    }

    /**
     * The asset with this serial if it was issued before, otherwise a new one.
     *
     * @param  array<string, string>  $row
     */
    private function assetFor(array $row, ?string $serial): Asset
    {
        if ($serial !== null && $existing = Asset::query()->where('serial_number', $serial)->first()) {
            return $existing;
        }

        return Asset::create([
            'category_id' => $this->categories[$row['category_code']],
            'name' => $row['item'],
            'manufacturer' => $row['manufacturer'] ?: null,
            'serial_number' => $serial,
            'condition' => AssetCondition::from($row['condition']),
            'notes' => collect([
                "Imported from the \"Stock items issued\" spreadsheet, row {$row['sheet_row']}.",
                $row['serial_note'],
            ])->filter()->join(' '),
        ]);
    }

    /**
     * Everything the spreadsheet said about this hand-out that has no column of its own.
     *
     * @param  array<string, string>  $row
     */
    private function notes(array $row): ?string
    {
        return collect([
            $row['comments'],
            $row['condition_raw'] ? "Condition recorded as \"{$row['condition_raw']}\"." : null,
            $row['recipient_note'],
            $row['date_note'],
            (int) $row['qty'] > 1 ? "Part of a batch of {$row['qty']} on spreadsheet row {$row['sheet_row']}." : null,
        ])->filter()->join(' ') ?: null;
    }
}
