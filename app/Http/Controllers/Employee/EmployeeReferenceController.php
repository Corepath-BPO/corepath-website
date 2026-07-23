<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEmployeeReferenceRequest;
use App\Http\Requests\UpdateEmployeeReferenceRequest;
use App\Models\Employee;
use App\Models\EmployeeReference;
use Illuminate\Http\RedirectResponse;

class EmployeeReferenceController extends Controller
{
    public function store(StoreEmployeeReferenceRequest $request, ?Employee $employee = null): RedirectResponse
    {
        $employee ??= $request->user()->employee;
        $this->authorize('update', $employee);

        $employee->references()->create($request->validated());

        return back();
    }

    public function update(UpdateEmployeeReferenceRequest $request, EmployeeReference $reference, ?Employee $employee = null): RedirectResponse
    {
        $employee ??= $reference->employee;
        $this->authorize('update', $employee);
        abort_unless($reference->employee_id === $employee->id, 404);

        $reference->update($request->validated());

        return back();
    }

    public function destroy(EmployeeReference $reference, ?Employee $employee = null): RedirectResponse
    {
        $employee ??= $reference->employee;
        $this->authorize('update', $employee);
        abort_unless($reference->employee_id === $employee->id, 404);

        $reference->delete();

        return back();
    }
}
