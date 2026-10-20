<?php

namespace App\Actions;

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Exceptions\AssetAssignmentException;
use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ReturnAsset
{
    /**
     * Close the asset's open assignment and put it back into company stock.
     *
     * @throws AssetAssignmentException
     */
    public function handle(
        Asset $asset,
        ?User $returnedTo = null,
        ?AssetCondition $condition = null,
        AssetStatus $newStatus = AssetStatus::Available,
        ?string $notes = null,
    ): AssetAssignment {
        return DB::transaction(function () use ($asset, $returnedTo, $condition, $newStatus, $notes) {
            $asset = Asset::query()->lockForUpdate()->findOrFail($asset->id);
            $assignment = $asset->currentAssignment;

            if ($assignment === null) {
                throw AssetAssignmentException::notAssigned($asset);
            }

            $condition ??= $asset->condition;

            $assignment->update([
                'returned_to' => $returnedTo?->id,
                'returned_at' => now(),
                'condition_on_return' => $condition,
                'return_notes' => $notes,
            ]);

            $previous = ['status' => $asset->status->value, 'condition' => $asset->condition->value];

            $asset->updateQuietly([
                'status' => $newStatus,
                'condition' => $condition,
            ]);

            AuditLog::record(
                event: 'asset.returned',
                description: "Asset {$asset->asset_tag} returned by {$assignment->employee->name}",
                subject: $asset,
                oldValues: $previous,
                newValues: ['status' => $newStatus->value, 'condition' => $condition->value],
                user: $returnedTo,
            );

            return $assignment;
        });
    }
}
