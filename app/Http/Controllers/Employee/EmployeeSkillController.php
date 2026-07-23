<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEmployeeSkillRequest;
use App\Http\Requests\UpdateEmployeeSkillRequest;
use App\Models\Employee;
use App\Models\EmployeeSkill;
use Illuminate\Http\RedirectResponse;

class EmployeeSkillController extends Controller
{
    public function store(StoreEmployeeSkillRequest $request, ?Employee $employee = null): RedirectResponse
    {
        $employee ??= $request->user()->employee;
        $this->authorize('update', $employee);

        $employee->skills()->create($request->validated());

        return back();
    }

    public function update(UpdateEmployeeSkillRequest $request, EmployeeSkill $skill, ?Employee $employee = null): RedirectResponse
    {
        $employee ??= $skill->employee;
        $this->authorize('update', $employee);
        abort_unless($skill->employee_id === $employee->id, 404);

        $skill->update($request->validated());

        return back();
    }

    public function destroy(EmployeeSkill $skill, ?Employee $employee = null): RedirectResponse
    {
        $employee ??= $skill->employee;
        $this->authorize('update', $employee);
        abort_unless($skill->employee_id === $employee->id, 404);

        $skill->delete();

        return back();
    }
}
