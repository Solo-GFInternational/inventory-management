<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\AssetStatus;
use App\Exceptions\AssetAssignmentException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAssetRequest;
use App\Http\Requests\UpdateAssetRequest;
use App\Http\Resources\AssetResource;
use App\Models\Asset;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class AssetController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $assets = Asset::query()
            ->unless($request->boolean('include_removed'), fn ($query) => $query->active())
            ->search($request->query('search'))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->enum('status', AssetStatus::class)))
            ->when($request->filled('category_id'), fn ($query) => $query->where('category_id', $request->integer('category_id')))
            ->when($request->filled('employee_id'), fn ($query) => $query->whereRelation('currentAssignment', 'employee_id', $request->integer('employee_id')))
            ->with(['category', 'currentAssignment.employee'])
            ->latest()
            ->paginate($request->integer('per_page', 25));

        return AssetResource::collection($assets);
    }

    public function store(StoreAssetRequest $request): AssetResource
    {
        $asset = Asset::create($request->validated());

        return new AssetResource($asset->load('category'));
    }

    public function show(Asset $asset): AssetResource
    {
        return new AssetResource($asset->load(['category', 'currentAssignment.employee']));
    }

    /**
     * @throws AssetAssignmentException
     */
    public function update(UpdateAssetRequest $request, Asset $asset): AssetResource
    {
        if ($request->has('status') && $asset->status === AssetStatus::Assigned) {
            throw AssetAssignmentException::stillAssigned($asset);
        }

        $asset->update($request->validated());

        return new AssetResource($asset->load(['category', 'currentAssignment.employee']));
    }

    /**
     * @throws AssetAssignmentException
     */
    public function destroy(Asset $asset): Response
    {
        if ($asset->status === AssetStatus::Assigned) {
            throw AssetAssignmentException::stillAssigned($asset);
        }

        $asset->deactivate();

        return response()->noContent();
    }
}
