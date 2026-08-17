<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEmployeeChildRequest;
use App\Http\Requests\UpdateEmployeeChildRequest;
use App\Models\Employee;
use App\Models\EmployeeChild;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EmployeeChildController extends Controller
{
    public function store(StoreEmployeeChildRequest $request, ?Employee $employee = null): RedirectResponse
    {
        $employee ??= $request->user()->employee;
        $this->authorize('update', $employee);

        $employee->children()->create($request->validated());

        return back();
    }

    /**
     * Both models are declared in URI order: implicit binding reads this
     * signature, and the dispatcher then passes the bound models
     * positionally, so a trailing optional {employee} binds to the wrong
     * argument on the admin routes.
     */
    public function update(UpdateEmployeeChildRequest $request, Employee $employee, EmployeeChild $child): RedirectResponse
    {
        $this->authorize('update', $employee);
        abort_unless($child->employee_id === $employee->id, 404);

        $child->update($request->validated());

        return back();
    }

    /**
     * The self route carries no {employee}; it is always the caller's own.
     */
    public function updateOwn(UpdateEmployeeChildRequest $request, EmployeeChild $child): RedirectResponse
    {
        return $this->update($request, $request->user()->employee, $child);
    }

    public function destroy(Employee $employee, EmployeeChild $child): RedirectResponse
    {
        $this->authorize('update', $employee);
        abort_unless($child->employee_id === $employee->id, 404);

        $child->delete();

        return back();
    }

    public function destroyOwn(Request $request, EmployeeChild $child): RedirectResponse
    {
        return $this->destroy($request->user()->employee, $child);
    }
}
