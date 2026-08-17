<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEmployeeEligibilityRequest;
use App\Http\Requests\UpdateEmployeeEligibilityRequest;
use App\Models\Employee;
use App\Models\EmployeeEligibility;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EmployeeEligibilityController extends Controller
{
    public function store(StoreEmployeeEligibilityRequest $request, ?Employee $employee = null): RedirectResponse
    {
        $employee ??= $request->user()->employee;
        $this->authorize('update', $employee);

        $employee->eligibilities()->create($request->validated());

        return back();
    }

    /**
     * Both models are declared in URI order: implicit binding reads this
     * signature, and the dispatcher then passes the bound models
     * positionally, so a trailing optional {employee} binds to the wrong
     * argument on the admin routes.
     */
    public function update(UpdateEmployeeEligibilityRequest $request, Employee $employee, EmployeeEligibility $eligibility): RedirectResponse
    {
        $this->authorize('update', $employee);
        abort_unless($eligibility->employee_id === $employee->id, 404);

        $eligibility->update($request->validated());

        return back();
    }

    /**
     * The self route carries no {employee}; it is always the caller's own.
     */
    public function updateOwn(UpdateEmployeeEligibilityRequest $request, EmployeeEligibility $eligibility): RedirectResponse
    {
        return $this->update($request, $request->user()->employee, $eligibility);
    }

    public function destroy(Employee $employee, EmployeeEligibility $eligibility): RedirectResponse
    {
        $this->authorize('update', $employee);
        abort_unless($eligibility->employee_id === $employee->id, 404);

        $eligibility->delete();

        return back();
    }

    public function destroyOwn(Request $request, EmployeeEligibility $eligibility): RedirectResponse
    {
        return $this->destroy($request->user()->employee, $eligibility);
    }
}
