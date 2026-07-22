<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEmployeeVoluntaryWorkRequest;
use App\Http\Requests\UpdateEmployeeVoluntaryWorkRequest;
use App\Models\Employee;
use App\Models\EmployeeVoluntaryWork;
use Illuminate\Http\RedirectResponse;

class EmployeeVoluntaryWorkController extends Controller
{
    public function store(StoreEmployeeVoluntaryWorkRequest $request, ?Employee $employee = null): RedirectResponse
    {
        $employee ??= $request->user()->employee;
        $this->authorize('update', $employee);

        $employee->voluntaryWorks()->create($request->validated());

        return back();
    }

    public function update(UpdateEmployeeVoluntaryWorkRequest $request, EmployeeVoluntaryWork $voluntaryWork, ?Employee $employee = null): RedirectResponse
    {
        $employee ??= $voluntaryWork->employee;
        $this->authorize('update', $employee);
        abort_unless($voluntaryWork->employee_id === $employee->id, 404);

        $voluntaryWork->update($request->validated());

        return back();
    }

    public function destroy(EmployeeVoluntaryWork $voluntaryWork, ?Employee $employee = null): RedirectResponse
    {
        $employee ??= $voluntaryWork->employee;
        $this->authorize('update', $employee);
        abort_unless($voluntaryWork->employee_id === $employee->id, 404);

        $voluntaryWork->delete();

        return back();
    }
}
