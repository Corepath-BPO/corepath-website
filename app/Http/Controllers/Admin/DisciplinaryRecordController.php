<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDisciplinaryRecordRequest;
use App\Models\DisciplinaryRecord;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

/**
 * Disciplinary records as HR keeps them, on the employee's staff record.
 *
 * Every action authorises through DisciplinaryRecordPolicy. Route-level module
 * access already keeps non-HR admins out; the policy checks keep it true if
 * these are ever mounted somewhere else.
 */
class DisciplinaryRecordController extends Controller
{
    public function store(StoreDisciplinaryRecordRequest $request, Employee $employee): RedirectResponse
    {
        DB::transaction(function () use ($request, $employee): void {
            $record = $employee->disciplinaryRecords()->create([
                ...$request->safe()->except('files'),
                'issued_by' => $request->user()->id,
            ]);

            // Files picked in the filing dialog go up with the record, so the
            // signed notice does not have to be attached in a second step.
            foreach ($request->file('files', []) as $file) {
                $record->attachFile($file);
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Disciplinary record filed.')]);

        return back();
    }

    public function update(StoreDisciplinaryRecordRequest $request, Employee $employee, DisciplinaryRecord $record): RedirectResponse
    {
        // Bound separately from the employee, so confirm it belongs to them --
        // otherwise an id from another person's file could be edited through
        // this route.
        abort_unless($record->employee_id === $employee->id, 404);
        $this->authorize('update', $record);

        $record->update($request->safe()->except('files'));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Disciplinary record updated.')]);

        return back();
    }

    public function destroy(Employee $employee, DisciplinaryRecord $record): RedirectResponse
    {
        abort_unless($record->employee_id === $employee->id, 404);
        $this->authorize('delete', $record);

        $record->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Disciplinary record removed.')]);

        return back();
    }
}
