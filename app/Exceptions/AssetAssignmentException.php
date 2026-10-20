<?php

namespace App\Exceptions;

use App\Models\Asset;
use App\Models\Employee;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AssetAssignmentException extends Exception
{
    public static function notAvailable(Asset $asset): self
    {
        return new self("Asset {$asset->asset_tag} cannot be assigned while its status is '{$asset->status->value}'.");
    }

    public static function inactiveEmployee(Employee $employee): self
    {
        return new self("Employee {$employee->name} is inactive and cannot receive assets.");
    }

    public static function notAssigned(Asset $asset): self
    {
        return new self("Asset {$asset->asset_tag} is not currently assigned to anyone.");
    }

    public static function stillAssigned(Asset $asset): self
    {
        return new self("Asset {$asset->asset_tag} is currently assigned and must be returned first.");
    }

    public static function employeeHoldsAssets(Employee $employee): self
    {
        return new self("Employee {$employee->name} still holds assets that must be returned first.");
    }

    /**
     * Render the exception as an HTTP response: a 409 for the API, or back to the page with the message for the web.
     */
    public function render(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json(['message' => $this->getMessage()], 409);
        }

        return back()->withErrors(['assignment' => $this->getMessage()]);
    }
}
