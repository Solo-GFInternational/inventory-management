<?php

namespace App\Http\Controllers;

use App\Enums\AssetStatus;
use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\AuditLog;
use App\Models\Category;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $statusCounts = Asset::query()
            ->active()
            ->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('dashboard', [
            'totalAssets' => $statusCounts->sum(),
            'statusCounts' => collect(AssetStatus::cases())->mapWithKeys(fn (AssetStatus $status) => [$status->value => (int) ($statusCounts[$status->value] ?? 0)]),
            'categories' => Category::query()
                ->active()
                ->withCount([
                    'assets' => fn ($query) => $query->active(),
                    'assets as assigned_count' => fn ($query) => $query->active()->where('status', AssetStatus::Assigned),
                    'assets as available_count' => fn ($query) => $query->active()->where('status', AssetStatus::Available),
                ])
                ->orderBy('name')
                ->get(),
            'overdueAssignments' => AssetAssignment::query()
                ->whereNull('returned_at')
                ->whereDate('expected_return_at', '<', today())
                ->with(['asset', 'employee'])
                ->orderBy('expected_return_at')
                ->limit(10)
                ->get(),
            'recentActivity' => AuditLog::query()
                ->whereIn('event', ['asset.assigned', 'asset.returned', 'asset.created'])
                ->with('user')
                ->latest('created_at')
                ->latest('id')
                ->limit(10)
                ->get(),
        ]);
    }
}
