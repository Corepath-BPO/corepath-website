<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEmployeeSalaryRequest;
use App\Models\Employee;
use App\Models\EmployeeSalary;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class EmployeeSalaryController extends Controller
{
    public function store(StoreEmployeeSalaryRequest $request, Employee $employee): RedirectResponse
    {
        $employee->salaries()->create([
            ...$request->validated(),
            'recorded_by' => $request->user()->id,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Salary change recorded.')]);

        return back();
    }

    public function update(StoreEmployeeSalaryRequest $request, Employee $employee, EmployeeSalary $salary): RedirectResponse
    {
        // Bound separately from the employee, so confirm it belongs to them --
        // otherwise an id from another record could be edited through this route.
        abort_unless($salary->employee_id === $employee->id, 404);

        $salary->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Salary record updated.')]);

        return back();
    }

    public function destroy(Employee $employee, EmployeeSalary $salary): RedirectResponse
    {
        abort_unless($salary->employee_id === $employee->id, 404);

        $salary->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Salary record removed.')]);

        return back();
    }
}
