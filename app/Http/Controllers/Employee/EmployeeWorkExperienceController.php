<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEmployeeWorkExperienceRequest;
use App\Http\Requests\UpdateEmployeeWorkExperienceRequest;
use App\Models\Employee;
use App\Models\EmployeeWorkExperience;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EmployeeWorkExperienceController extends Controller
{
    public function store(StoreEmployeeWorkExperienceRequest $request, ?Employee $employee = null): RedirectResponse
    {
        $employee ??= $request->user()->employee;
        $this->authorize('update', $employee);

        $employee->workExperiences()->create($request->validated());

        return back();
    }

    /**
     * The admin routes nest the row under {employee}, so both models are
     * declared in URI order. Implicit binding reads this signature to know
     * what to bind, and the dispatcher then passes the bound models
     * positionally -- a trailing optional {employee} would be handed in
     * first and bound to the wrong argument.
     */
    public function update(UpdateEmployeeWorkExperienceRequest $request, Employee $employee, EmployeeWorkExperience $workExperience): RedirectResponse
    {
        $this->authorize('update', $employee);
        abort_unless($workExperience->employee_id === $employee->id, 404);

        $workExperience->update($request->validated());

        return back();
    }

    /**
     * The self route carries no {employee}; it is always the caller's own.
     */
    public function updateOwn(UpdateEmployeeWorkExperienceRequest $request, EmployeeWorkExperience $workExperience): RedirectResponse
    {
        return $this->update($request, $request->user()->employee, $workExperience);
    }

    public function destroy(Employee $employee, EmployeeWorkExperience $workExperience): RedirectResponse
    {
        $this->authorize('update', $employee);
        abort_unless($workExperience->employee_id === $employee->id, 404);

        $workExperience->delete();

        return back();
    }

    public function destroyOwn(Request $request, EmployeeWorkExperience $workExperience): RedirectResponse
    {
        return $this->destroy($request->user()->employee, $workExperience);
    }
}
