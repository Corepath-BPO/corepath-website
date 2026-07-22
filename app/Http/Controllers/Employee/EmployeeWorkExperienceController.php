<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEmployeeWorkExperienceRequest;
use App\Http\Requests\UpdateEmployeeWorkExperienceRequest;
use App\Models\Employee;
use App\Models\EmployeeWorkExperience;
use Illuminate\Http\RedirectResponse;

class EmployeeWorkExperienceController extends Controller
{
    public function store(StoreEmployeeWorkExperienceRequest $request, ?Employee $employee = null): RedirectResponse
    {
        $employee ??= $request->user()->employee;
        $this->authorize('update', $employee);

        $employee->workExperiences()->create($request->validated());

        return back();
    }

    public function update(UpdateEmployeeWorkExperienceRequest $request, EmployeeWorkExperience $workExperience, ?Employee $employee = null): RedirectResponse
    {
        $employee ??= $workExperience->employee;
        $this->authorize('update', $employee);
        abort_unless($workExperience->employee_id === $employee->id, 404);

        $workExperience->update($request->validated());

        return back();
    }

    public function destroy(EmployeeWorkExperience $workExperience, ?Employee $employee = null): RedirectResponse
    {
        $employee ??= $workExperience->employee;
        $this->authorize('update', $employee);
        abort_unless($workExperience->employee_id === $employee->id, 404);

        $workExperience->delete();

        return back();
    }
}
