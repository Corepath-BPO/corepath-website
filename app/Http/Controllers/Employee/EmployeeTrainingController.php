<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEmployeeTrainingRequest;
use App\Http\Requests\UpdateEmployeeTrainingRequest;
use App\Models\Employee;
use App\Models\EmployeeTraining;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EmployeeTrainingController extends Controller
{
    public function store(StoreEmployeeTrainingRequest $request, ?Employee $employee = null): RedirectResponse
    {
        $employee ??= $request->user()->employee;
        $this->authorize('update', $employee);

        $employee->trainings()->create($request->validated());

        return back();
    }

    /**
     * Both models are declared in URI order: implicit binding reads this
     * signature, and the dispatcher then passes the bound models
     * positionally, so a trailing optional {employee} binds to the wrong
     * argument on the admin routes.
     */
    public function update(UpdateEmployeeTrainingRequest $request, Employee $employee, EmployeeTraining $training): RedirectResponse
    {
        $this->authorize('update', $employee);
        abort_unless($training->employee_id === $employee->id, 404);

        $training->update($request->validated());

        return back();
    }

    /**
     * The self route carries no {employee}; it is always the caller's own.
     */
    public function updateOwn(UpdateEmployeeTrainingRequest $request, EmployeeTraining $training): RedirectResponse
    {
        return $this->update($request, $request->user()->employee, $training);
    }

    public function destroy(Employee $employee, EmployeeTraining $training): RedirectResponse
    {
        $this->authorize('update', $employee);
        abort_unless($training->employee_id === $employee->id, 404);

        $training->delete();

        return back();
    }

    public function destroyOwn(Request $request, EmployeeTraining $training): RedirectResponse
    {
        return $this->destroy($request->user()->employee, $training);
    }
}
