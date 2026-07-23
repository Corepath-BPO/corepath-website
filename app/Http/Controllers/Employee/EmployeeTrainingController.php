<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEmployeeTrainingRequest;
use App\Http\Requests\UpdateEmployeeTrainingRequest;
use App\Models\Employee;
use App\Models\EmployeeTraining;
use Illuminate\Http\RedirectResponse;

class EmployeeTrainingController extends Controller
{
    public function store(StoreEmployeeTrainingRequest $request, ?Employee $employee = null): RedirectResponse
    {
        $employee ??= $request->user()->employee;
        $this->authorize('update', $employee);

        $employee->trainings()->create($request->validated());

        return back();
    }

    public function update(UpdateEmployeeTrainingRequest $request, EmployeeTraining $training, ?Employee $employee = null): RedirectResponse
    {
        $employee ??= $training->employee;
        $this->authorize('update', $employee);
        abort_unless($training->employee_id === $employee->id, 404);

        $training->update($request->validated());

        return back();
    }

    public function destroy(EmployeeTraining $training, ?Employee $employee = null): RedirectResponse
    {
        $employee ??= $training->employee;
        $this->authorize('update', $employee);
        abort_unless($training->employee_id === $employee->id, 404);

        $training->delete();

        return back();
    }
}
