<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreWorkShiftAssignmentRequest;
use App\Models\Employee;
use App\Models\WorkShiftAssignment;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * Which shift an employee is on, and from when.
 *
 * A change is a new row, never an edit to the one before it: the old row is
 * what every day already worked was judged against.
 */
class EmployeeShiftController extends Controller
{
    public function store(StoreWorkShiftAssignmentRequest $request, Employee $employee): RedirectResponse
    {
        $employee->shiftAssignments()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Shift assigned.')]);

        return back();
    }

    public function destroy(Employee $employee, WorkShiftAssignment $assignment): RedirectResponse
    {
        // Bound separately from the employee, so confirm it belongs to them --
        // otherwise an id from another record could be removed through this
        // route.
        abort_unless($assignment->employee_id === $employee->id, 404);

        $assignment->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Shift assignment removed. Days it covered are now judged against the assignment before it.'),
        ]);

        return back();
    }
}
