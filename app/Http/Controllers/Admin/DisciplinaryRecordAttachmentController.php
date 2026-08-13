<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDisciplinaryRecordAttachmentRequest;
use App\Models\DisciplinaryRecord;
use App\Models\DisciplinaryRecordAttachment;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * The paper trail: the notice as issued, the employee's written explanation,
 * the decision scanned back in with signatures on it.
 *
 * Uploads land on the private disk. Both HR and the employee read them through
 * App\Http\Controllers\DisciplinaryRecordController::attachment(), which checks
 * who is asking -- these files must never be servable from public storage.
 */
class DisciplinaryRecordAttachmentController extends Controller
{
    public function store(StoreDisciplinaryRecordAttachmentRequest $request, Employee $employee, DisciplinaryRecord $record): RedirectResponse
    {
        abort_unless($record->employee_id === $employee->id, 404);
        $this->authorize('update', $record);

        $file = $request->file('file');

        $record->attachments()->create([
            'title' => $request->validated('title'),
            'file_path' => $file->store('disciplinary-records', 'local'),
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType(),
            'size' => $file->getSize(),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('File attached.')]);

        return back();
    }

    public function destroy(Employee $employee, DisciplinaryRecord $record, DisciplinaryRecordAttachment $attachment): RedirectResponse
    {
        abort_unless($record->employee_id === $employee->id, 404);
        abort_unless($attachment->disciplinary_record_id === $record->id, 404);
        $this->authorize('update', $record);

        $attachment->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('File removed.')]);

        return back();
    }
}
