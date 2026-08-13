<?php

namespace App\Http\Controllers;

use App\Models\DisciplinaryRecord;
use App\Models\DisciplinaryRecordAttachment;
use App\Models\Employee;
use App\Support\DisciplinaryRecordPayload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * A staff member's own disciplinary records.
 *
 * Somebody's record of being disciplined is theirs to read. Withholding it
 * would leave them unable to answer it, and the acknowledgement below is only
 * worth anything if they could see what they were acknowledging.
 *
 * Everything here authorises through DisciplinaryRecordPolicy, which admits
 * exactly two parties: the employee, and HR.
 */
class DisciplinaryRecordController extends Controller
{
    public function index(Request $request): Response
    {
        $employee = $request->user()->employee;

        $records = $employee === null ? [] : $employee->disciplinaryRecords()
            ->with(['issuer:id,name', 'attachments'])
            ->get()
            ->map(fn (DisciplinaryRecord $record): array => DisciplinaryRecordPayload::for($record))
            ->all();

        return Inertia::render('disciplinary-records/Index', [
            'records' => $records,
            // Records they have not yet confirmed seeing. Drives the prompt on
            // the page and the badge in the sidebar.
            'unacknowledged' => collect($records)
                ->reject(fn (array $record): bool => $record['is_acknowledged'])
                ->count(),
        ]);
    }

    /**
     * The employee confirming they have seen it.
     *
     * Confirmed by pressing a button rather than by opening the record: unlike
     * an announcement, this one is evidence that a decision was received, and
     * evidence should be something the person actually did.
     */
    public function acknowledge(Request $request, DisciplinaryRecord $record): RedirectResponse
    {
        $this->authorize('acknowledge', $record);

        $record->acknowledge();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Record acknowledged.')]);

        return back();
    }

    /**
     * A file off a record, for whoever is entitled to read the record.
     *
     * The one door for these files. HR's screen links here too, rather than
     * having a second download route with its own idea of who may pass.
     */
    public function attachment(Request $request, DisciplinaryRecord $record, DisciplinaryRecordAttachment $attachment): StreamedResponse
    {
        $this->authorize('view', $record);

        // A valid id from another record must not be readable through this
        // record's URL.
        abort_unless($attachment->disciplinary_record_id === $record->id, 404);
        abort_unless(Storage::disk('local')->exists($attachment->file_path), 404);

        return Storage::disk('local')->download($attachment->file_path, $attachment->original_name);
    }

    /**
     * The records HR keeps on one employee, for the staff record screen.
     *
     * @return list<array<string, mixed>>
     */
    public static function forEmployee(Employee $employee): array
    {
        return $employee->disciplinaryRecords()
            ->with(['issuer:id,name', 'attachments'])
            ->get()
            ->map(fn (DisciplinaryRecord $record): array => DisciplinaryRecordPayload::for($record, true))
            ->all();
    }
}
