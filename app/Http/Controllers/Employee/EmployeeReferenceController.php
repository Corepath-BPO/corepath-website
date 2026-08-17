<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEmployeeReferenceRequest;
use App\Http\Requests\UpdateEmployeeReferenceRequest;
use App\Models\Employee;
use App\Models\EmployeeReference;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EmployeeReferenceController extends Controller
{
    public function store(StoreEmployeeReferenceRequest $request, ?Employee $employee = null): RedirectResponse
    {
        $employee ??= $request->user()->employee;
        $this->authorize('update', $employee);

        $employee->references()->create($request->validated());

        return back();
    }

    /**
     * Both models are declared in URI order: implicit binding reads this
     * signature, and the dispatcher then passes the bound models
     * positionally, so a trailing optional {employee} binds to the wrong
     * argument on the admin routes.
     */
    public function update(UpdateEmployeeReferenceRequest $request, Employee $employee, EmployeeReference $reference): RedirectResponse
    {
        $this->authorize('update', $employee);
        abort_unless($reference->employee_id === $employee->id, 404);

        $reference->update($request->validated());

        return back();
    }

    /**
     * The self route carries no {employee}; it is always the caller's own.
     */
    public function updateOwn(UpdateEmployeeReferenceRequest $request, EmployeeReference $reference): RedirectResponse
    {
        return $this->update($request, $request->user()->employee, $reference);
    }

    public function destroy(Employee $employee, EmployeeReference $reference): RedirectResponse
    {
        $this->authorize('update', $employee);
        abort_unless($reference->employee_id === $employee->id, 404);

        $reference->delete();

        return back();
    }

    public function destroyOwn(Request $request, EmployeeReference $reference): RedirectResponse
    {
        return $this->destroy($request->user()->employee, $reference);
    }
}
