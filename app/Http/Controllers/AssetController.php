<?php

namespace App\Http\Controllers;

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Exceptions\AssetAssignmentException;
use App\Http\Requests\StoreAssetRequest;
use App\Http\Requests\UpdateAssetRequest;
use App\Models\Asset;
use App\Models\Category;
use App\Models\Employee;
use App\Services\AssetQrCodeGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class AssetController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->only(['search', 'status', 'category_id', 'include_removed']);

        $assets = Asset::query()
            ->unless($request->boolean('include_removed'), fn ($query) => $query->active())
            ->search($request->query('search'))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->enum('status', AssetStatus::class)))
            ->when($request->filled('category_id'), fn ($query) => $query->where('category_id', $request->integer('category_id')))
            ->with(['category', 'currentAssignment.employee'])
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('assets.index', [
            'assets' => $assets,
            'filters' => $filters,
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('assets.create', $this->formOptions());
    }

    public function store(StoreAssetRequest $request): RedirectResponse
    {
        $asset = Asset::create($request->validated());

        return redirect()->route('assets.show', $asset)
            ->with('status', "{$asset->name} was added with code {$asset->asset_tag}.");
    }

    /**
     * The item's own page, which its QR code opens.
     */
    public function show(Asset $asset): View
    {
        $asset->load([
            'category',
            'currentAssignment.employee',
            'currentAssignment.assignedBy',
            'assignments' => fn ($query) => $query->with(['employee', 'assignedBy', 'returnedTo'])->latest('assigned_at'),
        ]);

        return view('assets.show', [
            'asset' => $asset,
            'activity' => $asset->auditLogs()->with('user')->limit(15)->get(),
            'employees' => $asset->isAssignable()
                ? Employee::query()->active()->orderBy('name')->get(['id', 'name', 'department', 'employee_number'])
                : collect(),
        ]);
    }

    public function edit(Asset $asset): View
    {
        return view('assets.edit', ['asset' => $asset, ...$this->formOptions()]);
    }

    /**
     * While an item is assigned its status is owned by the assign/return workflow, so any submitted status is ignored.
     */
    public function update(UpdateAssetRequest $request, Asset $asset): RedirectResponse
    {
        $asset->update($request->safe()->except($asset->status === AssetStatus::Assigned ? ['status'] : []));

        return redirect()->route('assets.show', $asset)->with('status', 'The item was updated.');
    }

    /**
     * Remove the item from the inventory by deactivating it (active_yn = 0). Rows are never deleted.
     *
     * @throws AssetAssignmentException
     */
    public function destroy(Asset $asset): RedirectResponse
    {
        if ($asset->status === AssetStatus::Assigned) {
            throw AssetAssignmentException::stillAssigned($asset);
        }

        $asset->deactivate();

        return redirect()->route('assets.index')->with('status', "{$asset->asset_tag} was removed from the inventory.");
    }

    /**
     * Put a removed item back into the inventory.
     */
    public function restore(Asset $asset): RedirectResponse
    {
        $asset->update(['active_yn' => true]);

        return redirect()->route('assets.show', $asset)->with('status', "{$asset->asset_tag} is back in the inventory.");
    }

    public function qrCode(Request $request, Asset $asset, AssetQrCodeGenerator $generator): Response
    {
        $disposition = $request->boolean('download') ? 'attachment' : 'inline';

        return response($generator->svg($asset), 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => "{$disposition}; filename=\"{$asset->asset_tag}.svg\"",
        ]);
    }

    /**
     * A printable label: the QR code with the code written underneath.
     */
    public function label(Asset $asset, AssetQrCodeGenerator $generator): View
    {
        return view('assets.label', [
            'asset' => $asset->load('category'),
            'qrSvg' => $generator->svg($asset, 220),
            'scanUrl' => $generator->payload($asset),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'categories' => Category::query()->active()->orderBy('name')->get(),
            'statuses' => AssetStatus::manuallySettable(),
            'conditions' => AssetCondition::cases(),
        ];
    }
}
