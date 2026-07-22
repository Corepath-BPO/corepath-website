<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEmployeeChildRequest;
use App\Http\Requests\UpdateEmployeeChildRequest;
use App\Models\Employee;
use App\Models\EmployeeChild;
use Illuminate\Http\RedirectResponse;

class EmployeeChildController extends Controller
{
    public function store(StoreEmployeeChildRequest $request, ?Employee $employee = null): RedirectResponse
    {
        $employee ??= $request->user()->employee;
        $this->authorize('update', $employee);

        $employee->children()->create($request->validated());

        return back();
    }

    public function update(UpdateEmployeeChildRequest $request, EmployeeChild $child, ?Employee $employee = null): RedirectResponse
    {
        $employee ??= $child->employee;
        $this->authorize('update', $employee);
        abort_unless($child->employee_id === $employee->id, 404);

        $child->update($request->validated());

        return back();
    }

    public function destroy(EmployeeChild $child, ?Employee $employee = null): RedirectResponse
    {
        $employee ??= $child->employee;
        $this->authorize('update', $employee);
        abort_unless($child->employee_id === $employee->id, 404);

        $child->delete();

        return back();
    }
}
