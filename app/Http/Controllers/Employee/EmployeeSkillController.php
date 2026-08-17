<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEmployeeSkillRequest;
use App\Http\Requests\UpdateEmployeeSkillRequest;
use App\Models\Employee;
use App\Models\EmployeeSkill;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EmployeeSkillController extends Controller
{
    public function store(StoreEmployeeSkillRequest $request, ?Employee $employee = null): RedirectResponse
    {
        $employee ??= $request->user()->employee;
        $this->authorize('update', $employee);

        $employee->skills()->create($request->validated());

        return back();
    }

    /**
     * Both models are declared in URI order: implicit binding reads this
     * signature, and the dispatcher then passes the bound models
     * positionally, so a trailing optional {employee} binds to the wrong
     * argument on the admin routes.
     */
    public function update(UpdateEmployeeSkillRequest $request, Employee $employee, EmployeeSkill $skill): RedirectResponse
    {
        $this->authorize('update', $employee);
        abort_unless($skill->employee_id === $employee->id, 404);

        $skill->update($request->validated());

        return back();
    }

    /**
     * The self route carries no {employee}; it is always the caller's own.
     */
    public function updateOwn(UpdateEmployeeSkillRequest $request, EmployeeSkill $skill): RedirectResponse
    {
        return $this->update($request, $request->user()->employee, $skill);
    }

    public function destroy(Employee $employee, EmployeeSkill $skill): RedirectResponse
    {
        $this->authorize('update', $employee);
        abort_unless($skill->employee_id === $employee->id, 404);

        $skill->delete();

        return back();
    }

    public function destroyOwn(Request $request, EmployeeSkill $skill): RedirectResponse
    {
        return $this->destroy($request->user()->employee, $skill);
    }
}
