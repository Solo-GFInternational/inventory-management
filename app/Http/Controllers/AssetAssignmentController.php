<?php

namespace App\Http\Controllers;

use App\Actions\AssignAsset;
use App\Actions\ReturnAsset;
use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Exceptions\AssetAssignmentException;
use App\Http\Requests\AssignAssetRequest;
use App\Http\Requests\ReturnAssetRequest;
use App\Models\Asset;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;

class AssetAssignmentController extends Controller
{
    /**
     * Hand the item out to an employee.
     *
     * @throws AssetAssignmentException
     */
    public function store(AssignAssetRequest $request, Asset $asset, AssignAsset $assignAsset): RedirectResponse
    {
        $employee = Employee::findOrFail($request->validated('employee_id'));

        $assignAsset->handle(
            asset: $asset,
            employee: $employee,
            assignedBy: $request->user(),
            expectedReturnAt: $request->date('expected_return_at'),
            notes: $request->validated('notes'),
        );

        return redirect()->route('assets.show', $asset)
            ->with('status', "{$asset->asset_tag} is now assigned to {$employee->name}.")
            ->with('status_title', 'Assigned');
    }

    /**
     * Take the item back into company stock.
     *
     * @throws AssetAssignmentException
     */
    public function destroy(ReturnAssetRequest $request, Asset $asset, ReturnAsset $returnAsset): RedirectResponse
    {
        $returnAsset->handle(
            asset: $asset,
            returnedTo: $request->user(),
            condition: $request->enum('condition', AssetCondition::class),
            newStatus: $request->enum('status', AssetStatus::class) ?? AssetStatus::Available,
            notes: $request->validated('notes'),
        );

        return redirect()->route('assets.show', $asset)
            ->with('status', "{$asset->asset_tag} has been returned to the company.")
            ->with('status_title', 'Returned');
    }
}
