<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\AssignAsset;
use App\Actions\ReturnAsset;
use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Exceptions\AssetAssignmentException;
use App\Http\Controllers\Controller;
use App\Http\Requests\AssignAssetRequest;
use App\Http\Requests\ReturnAssetRequest;
use App\Http\Resources\AssetAssignmentResource;
use App\Models\Asset;
use App\Models\Employee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AssetAssignmentController extends Controller
{
    /**
     * Assignment history for an asset, newest first.
     */
    public function index(Asset $asset): AnonymousResourceCollection
    {
        return AssetAssignmentResource::collection(
            $asset->assignments()
                ->with(['employee', 'assignedBy', 'returnedTo'])
                ->latest('assigned_at')
                ->paginate(25)
        );
    }

    /**
     * @throws AssetAssignmentException
     */
    public function assign(AssignAssetRequest $request, Asset $asset, AssignAsset $assignAsset): JsonResponse
    {
        $assignment = $assignAsset->handle(
            asset: $asset,
            employee: Employee::findOrFail($request->validated('employee_id')),
            assignedBy: $request->user(),
            expectedReturnAt: $request->date('expected_return_at'),
            notes: $request->validated('notes'),
        );

        return (new AssetAssignmentResource($assignment->load(['asset.category', 'employee', 'assignedBy'])))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * @throws AssetAssignmentException
     */
    public function return(ReturnAssetRequest $request, Asset $asset, ReturnAsset $returnAsset): AssetAssignmentResource
    {
        $assignment = $returnAsset->handle(
            asset: $asset,
            returnedTo: $request->user(),
            condition: $request->enum('condition', AssetCondition::class),
            newStatus: $request->enum('status', AssetStatus::class) ?? AssetStatus::Available,
            notes: $request->validated('notes'),
        );

        return new AssetAssignmentResource($assignment->load(['asset.category', 'employee', 'assignedBy', 'returnedTo']));
    }
}
