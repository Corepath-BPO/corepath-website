<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEmployeeEducationRequest;
use App\Http\Requests\UpdateEmployeeEducationRequest;
use App\Models\Employee;
use App\Models\EmployeeEducation;
use Illuminate\Http\RedirectResponse;

class EmployeeEducationController extends Controller
{
    public function store(StoreEmployeeEducationRequest $request, ?Employee $employee = null): RedirectResponse
    {
        $employee ??= $request->user()->employee;
        $this->authorize('update', $employee);

        $employee->educations()->create($request->validated());

        return back();
    }

    public function update(UpdateEmployeeEducationRequest $request, EmployeeEducation $education, ?Employee $employee = null): RedirectResponse
    {
        $employee ??= $education->employee;
        $this->authorize('update', $employee);
        abort_unless($education->employee_id === $employee->id, 404);

        $education->update($request->validated());

        return back();
    }

    public function destroy(EmployeeEducation $education, ?Employee $employee = null): RedirectResponse
    {
        $employee ??= $education->employee;
        $this->authorize('update', $employee);
        abort_unless($education->employee_id === $employee->id, 404);

        $education->delete();

        return back();
    }
}
