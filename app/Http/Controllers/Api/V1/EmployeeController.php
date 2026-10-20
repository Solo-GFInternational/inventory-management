<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\AssetAssignmentException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEmployeeRequest;
use App\Http\Requests\UpdateEmployeeRequest;
use App\Http\Resources\EmployeeResource;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class EmployeeController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $employees = Employee::query()
            ->search($request->query('search'))
            ->when($request->has('active_yn'), fn ($query) => $query->where('active_yn', $request->boolean('active_yn')))
            ->when($request->filled('department'), fn ($query) => $query->where('department', $request->query('department')))
            ->withCount('openAssignments')
            ->orderBy('name')
            ->paginate($request->integer('per_page', 25));

        return EmployeeResource::collection($employees);
    }

    public function store(StoreEmployeeRequest $request): EmployeeResource
    {
        return new EmployeeResource(Employee::create($request->validated()));
    }

    /**
     * Show an employee together with the equipment they currently hold.
     */
    public function show(Employee $employee): EmployeeResource
    {
        return new EmployeeResource($employee->load('openAssignments.asset.category'));
    }

    public function update(UpdateEmployeeRequest $request, Employee $employee): EmployeeResource
    {
        $employee->update($request->validated());

        return new EmployeeResource($employee);
    }

    /**
     * @throws AssetAssignmentException
     */
    public function destroy(Employee $employee): Response
    {
        if ($employee->openAssignments()->exists()) {
            throw AssetAssignmentException::employeeHoldsAssets($employee);
        }

        $employee->deactivate();

        return response()->noContent();
    }
}
