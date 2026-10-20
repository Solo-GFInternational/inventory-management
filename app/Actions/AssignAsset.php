<?php

namespace App\Actions;

use App\Enums\AssetStatus;
use App\Exceptions\AssetAssignmentException;
use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class AssignAsset
{
    /**
     * Hand an available asset out to an employee and record it in the assignment history.
     *
     * @throws AssetAssignmentException
     */
    public function handle(
        Asset $asset,
        Employee $employee,
        ?User $assignedBy = null,
        ?CarbonInterface $expectedReturnAt = null,
        ?string $notes = null,
    ): AssetAssignment {
        if (! $employee->active_yn) {
            throw AssetAssignmentException::inactiveEmployee($employee);
        }

        return DB::transaction(function () use ($asset, $employee, $assignedBy, $expectedReturnAt, $notes) {
            $asset = Asset::query()->lockForUpdate()->findOrFail($asset->id);

            if (! $asset->isAssignable()) {
                throw AssetAssignmentException::notAvailable($asset);
            }

            $assignment = $asset->assignments()->create([
                'employee_id' => $employee->id,
                'assigned_by' => $assignedBy?->id,
                'assigned_at' => now(),
                'expected_return_at' => $expectedReturnAt,
                'condition_on_assignment' => $asset->condition,
                'assignment_notes' => $notes,
            ]);

            $asset->updateQuietly(['status' => AssetStatus::Assigned]);

            AuditLog::record(
                event: 'asset.assigned',
                description: "Assigned asset {$asset->asset_tag} to {$employee->name}",
                subject: $asset,
                newValues: [
                    'employee_id' => $employee->id,
                    'employee' => $employee->name,
                    'expected_return_at' => $expectedReturnAt?->toDateString(),
                ],
                user: $assignedBy,
            );

            return $assignment;
        });
    }
}
