<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEmployeeEducationRequest;
use App\Http\Requests\UpdateEmployeeEducationRequest;
use App\Models\Employee;
use App\Models\EmployeeEducation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EmployeeEducationController extends Controller
{
    public function store(StoreEmployeeEducationRequest $request, ?Employee $employee = null): RedirectResponse
    {
        $employee ??= $request->user()->employee;
        $this->authorize('update', $employee);

        $employee->educations()->create($request->validated());

        return back();
    }

    /**
     * Both models are declared in URI order: implicit binding reads this
     * signature, and the dispatcher then passes the bound models
     * positionally, so a trailing optional {employee} binds to the wrong
     * argument on the admin routes.
     */
    public function update(UpdateEmployeeEducationRequest $request, Employee $employee, EmployeeEducation $education): RedirectResponse
    {
        $this->authorize('update', $employee);
        abort_unless($education->employee_id === $employee->id, 404);

        $education->update($request->validated());

        return back();
    }

    /**
     * The self route carries no {employee}; it is always the caller's own.
     */
    public function updateOwn(UpdateEmployeeEducationRequest $request, EmployeeEducation $education): RedirectResponse
    {
        return $this->update($request, $request->user()->employee, $education);
    }

    public function destroy(Employee $employee, EmployeeEducation $education): RedirectResponse
    {
        $this->authorize('update', $employee);
        abort_unless($education->employee_id === $employee->id, 404);

        $education->delete();

        return back();
    }

    public function destroyOwn(Request $request, EmployeeEducation $education): RedirectResponse
    {
        return $this->destroy($request->user()->employee, $education);
    }
}
