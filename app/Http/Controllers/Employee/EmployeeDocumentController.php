<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEmployeeDocumentRequest;
use App\Http\Requests\UpdateEmployeeDocumentRequest;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeDocumentController extends Controller
{
    /**
     * Authorised by StoreEmployeeDocumentRequest, which also lets an owner
     * hand in a required document after their file is locked.
     */
    public function store(StoreEmployeeDocumentRequest $request, ?Employee $employee = null): RedirectResponse
    {
        $employee ??= $request->user()->employee;

        $file = $request->file('file');

        $employee->documents()->create([
            'document_type_id' => $request->validated('document_type_id'),
            'title' => $request->validated('title'),
            'file_path' => $file->store('employee-documents', 'local'),
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType(),
            'size' => $file->getSize(),
        ]);

        return back();
    }

    public function download(EmployeeDocument $document, ?Employee $employee = null): StreamedResponse
    {
        $employee ??= $document->employee;
        $this->authorize('view', $employee);
        abort_unless($document->employee_id === $employee->id, 404);
        abort_unless(Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->download($document->file_path, $document->original_name);
    }

    /**
     * Re-file an upload under another type, e.g. a resume that was migrated
     * onto "Other". Only the type changes; the file itself is untouched.
     */
    public function update(UpdateEmployeeDocumentRequest $request, Employee $employee, EmployeeDocument $document): RedirectResponse
    {
        abort_unless($document->employee_id === $employee->id, 404);

        $document->update(['document_type_id' => $request->validated('document_type_id')]);

        return back();
    }

    public function destroy(Employee $employee, EmployeeDocument $document): RedirectResponse
    {
        $this->authorize('update', $employee);
        abort_unless($document->employee_id === $employee->id, 404);

        $document->delete();

        return back();
    }

    public function destroyOwn(Request $request, EmployeeDocument $document): RedirectResponse
    {
        return $this->destroy($request->user()->employee, $document);
    }
}
