<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReviewDisciplinaryReplyRequest;
use App\Http\Requests\StoreDisciplinaryRecordRequest;
use App\Models\DisciplinaryRecord;
use App\Models\Employee;
use App\Notifications\DisciplinaryRecordFiled;
use App\Notifications\DisciplinaryReplyReviewed;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

/**
 * Filing, correcting and removing disciplinary records.
 *
 * Mounted twice: under /admin/staff for HR, and under /team for supervisors,
 * who are usually not admins. Every action authorises through
 * DisciplinaryRecordPolicy, so the two doors admit exactly the same people to
 * exactly the same records.
 */
class DisciplinaryRecordController extends Controller
{
    public function store(StoreDisciplinaryRecordRequest $request, Employee $employee): RedirectResponse
    {
        $record = DB::transaction(function () use ($request, $employee): DisciplinaryRecord {
            $record = $employee->disciplinaryRecords()->create([
                ...$this->fields($request),
                'issued_by' => $request->user()->id,
            ]);

            // Files picked in the filing dialog go up with the record, so the
            // signed notice does not have to be attached in a second step.
            foreach ($request->file('files', []) as $file) {
                $record->attachFile($file);
            }

            return $record;
        });

        $this->notifyFiled($record, $this->copiedOn($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Disciplinary record filed.')]);

        return back();
    }

    /**
     * The record's own fields from the form. Whether the case was
     * procedurally compliant is HR's audit of it, so a supervisor's value is
     * dropped rather than trusted, whatever they send.
     *
     * @return array<string, mixed>
     */
    private function fields(StoreDisciplinaryRecordRequest $request): array
    {
        $except = ['files', 'cc_emails'];

        if ($request->user()->cannot('manage', DisciplinaryRecord::class)) {
            $except[] = 'procedurally_compliant';
        }

        return $request->safe()->except($except);
    }

    /**
     * Who is copied on the filing email. HR and admins may change the list on
     * the form; a supervisor who is not an admin gets the default whatever
     * they send, since they see it read-only.
     *
     * @return list<string>
     */
    private function copiedOn(StoreDisciplinaryRecordRequest $request): array
    {
        if ($request->user()->isAdmin() && $request->has('cc_emails')) {
            return $request->validated('cc_emails') ?? [];
        }

        return config('discipline.cc_emails');
    }

    /**
     * Emails the employee with the list copied. Sent after the transaction,
     * so nobody is told about a record that was rolled back.
     *
     * @param  list<string>  $cc
     */
    private function notifyFiled(DisciplinaryRecord $record, array $cc): void
    {
        $record->load(['employee.user', 'issuer:id,name']);
        $employeeUser = $record->employee->user;

        if ($employeeUser === null) {
            return;
        }

        $cc = collect($cc)
            ->reject(fn (string $address): bool => strcasecmp($address, (string) $employeeUser->email) === 0)
            ->values()
            ->all();

        $employeeUser->notify(new DisciplinaryRecordFiled($record, $cc));
    }

    public function update(StoreDisciplinaryRecordRequest $request, Employee $employee, DisciplinaryRecord $record): RedirectResponse
    {
        // Bound separately from the employee, so confirm it belongs to them --
        // otherwise an id from another person's file could be edited through
        // this route.
        abort_unless($record->employee_id === $employee->id, 404);
        $this->authorize('update', $record);

        $record->update($this->fields($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Disciplinary record updated.')]);

        return back();
    }

    /**
     * HR's conclusion on the employee's reply. Final once given, and the
     * employee is told there is something to read.
     */
    public function review(ReviewDisciplinaryReplyRequest $request, Employee $employee, DisciplinaryRecord $record): RedirectResponse
    {
        abort_unless($record->employee_id === $employee->id, 404);
        $this->authorize('review', $record);

        $record->forceFill([
            'review_outcome' => $request->validated('outcome'),
            'review_note' => $request->validated('note'),
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ])->save();

        $employee->user?->notify(new DisciplinaryReplyReviewed($record));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Review saved. The employee has been told.')]);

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
