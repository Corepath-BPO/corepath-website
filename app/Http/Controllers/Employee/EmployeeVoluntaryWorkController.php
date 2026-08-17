<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEmployeeVoluntaryWorkRequest;
use App\Http\Requests\UpdateEmployeeVoluntaryWorkRequest;
use App\Models\Employee;
use App\Models\EmployeeVoluntaryWork;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EmployeeVoluntaryWorkController extends Controller
{
    public function store(StoreEmployeeVoluntaryWorkRequest $request, ?Employee $employee = null): RedirectResponse
    {
        $employee ??= $request->user()->employee;
        $this->authorize('update', $employee);

        $employee->voluntaryWorks()->create($request->validated());

        return back();
    }

    /**
     * Both models are declared in URI order: implicit binding reads this
     * signature, and the dispatcher then passes the bound models
     * positionally, so a trailing optional {employee} binds to the wrong
     * argument on the admin routes.
     */
    public function update(UpdateEmployeeVoluntaryWorkRequest $request, Employee $employee, EmployeeVoluntaryWork $voluntaryWork): RedirectResponse
    {
        $this->authorize('update', $employee);
        abort_unless($voluntaryWork->employee_id === $employee->id, 404);

        $voluntaryWork->update($request->validated());

        return back();
    }

    /**
     * The self route carries no {employee}; it is always the caller's own.
     */
    public function updateOwn(UpdateEmployeeVoluntaryWorkRequest $request, EmployeeVoluntaryWork $voluntaryWork): RedirectResponse
    {
        return $this->update($request, $request->user()->employee, $voluntaryWork);
    }

    public function destroy(Employee $employee, EmployeeVoluntaryWork $voluntaryWork): RedirectResponse
    {
        $this->authorize('update', $employee);
        abort_unless($voluntaryWork->employee_id === $employee->id, 404);

        $voluntaryWork->delete();

        return back();
    }

    public function destroyOwn(Request $request, EmployeeVoluntaryWork $voluntaryWork): RedirectResponse
    {
        return $this->destroy($request->user()->employee, $voluntaryWork);
    }
}
