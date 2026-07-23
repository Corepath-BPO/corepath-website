<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEmployeeEligibilityRequest;
use App\Http\Requests\UpdateEmployeeEligibilityRequest;
use App\Models\Employee;
use App\Models\EmployeeEligibility;
use Illuminate\Http\RedirectResponse;

class EmployeeEligibilityController extends Controller
{
    public function store(StoreEmployeeEligibilityRequest $request, ?Employee $employee = null): RedirectResponse
    {
        $employee ??= $request->user()->employee;
        $this->authorize('update', $employee);

        $employee->eligibilities()->create($request->validated());

        return back();
    }

    public function update(UpdateEmployeeEligibilityRequest $request, EmployeeEligibility $eligibility, ?Employee $employee = null): RedirectResponse
    {
        $employee ??= $eligibility->employee;
        $this->authorize('update', $employee);
        abort_unless($eligibility->employee_id === $employee->id, 404);

        $eligibility->update($request->validated());

        return back();
    }

    public function destroy(EmployeeEligibility $eligibility, ?Employee $employee = null): RedirectResponse
    {
        $employee ??= $eligibility->employee;
        $this->authorize('update', $employee);
        abort_unless($eligibility->employee_id === $employee->id, 404);

        $eligibility->delete();

        return back();
    }
}
