<?php

namespace App\Http\Controllers;

use App\Exceptions\AssetAssignmentException;
use App\Http\Requests\StoreEmployeeRequest;
use App\Http\Requests\UpdateEmployeeRequest;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $employees = Employee::query()
            ->search($request->query('search'))
            ->when($request->filled('department'), fn ($query) => $query->where('department', $request->query('department')))
            ->withCount('openAssignments')
            ->orderByDesc('active_yn')
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('employees.index', [
            'employees' => $employees,
            'search' => $request->query('search'),
            'department' => $request->query('department'),
            'departments' => Employee::query()->whereNotNull('department')->distinct()->orderBy('department')->pluck('department'),
        ]);
    }

    public function store(StoreEmployeeRequest $request): RedirectResponse
    {
        $employee = Employee::create($request->validated());

        return redirect()->route('employees.show', $employee)->with('status', "{$employee->name} was added.");
    }

    /**
     * The employee's page: what they hold now and everything they have held before.
     */
    public function show(Employee $employee): View
    {
        $employee->load([
            'assignments' => fn ($query) => $query->with(['asset.category', 'assignedBy', 'returnedTo'])->latest('assigned_at'),
        ]);

        [$current, $past] = $employee->assignments->partition(fn ($assignment) => $assignment->isOpen());

        return view('employees.show', [
            'employee' => $employee,
            'currentAssignments' => $current,
            'pastAssignments' => $past,
        ]);
    }

    public function update(UpdateEmployeeRequest $request, Employee $employee): RedirectResponse
    {
        $employee->update($request->validated());

        return redirect()->route('employees.show', $employee)->with('status', 'The employee was updated.');
    }

    /**
     * @throws AssetAssignmentException
     */
    public function destroy(Employee $employee): RedirectResponse
    {
        if ($employee->openAssignments()->exists()) {
            throw AssetAssignmentException::employeeHoldsAssets($employee);
        }

        $employee->deactivate();

        return redirect()->route('employees.index')->with('status', "{$employee->name} was removed.");
    }
}
