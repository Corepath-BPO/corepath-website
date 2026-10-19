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
            // Detected from the bytes, not what the uploader's browser claimed.
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
        ]);

        return back();
    }

    /**
     * HR's download, from the staff record. The employee comes first because
     * route parameters are handed over in URL order.
     */
    public function download(Employee $employee, EmployeeDocument $document): StreamedResponse
    {
        $this->authorize('view', $employee);
        abort_unless($document->employee_id === $employee->id, 404);
        abort_unless(Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->download($document->file_path, $document->original_name);
    }

    /**
     * The owner's download, from their own Information Sheet. Authorised
     * against the document's employee, so anyone else is refused.
     */
    public function downloadOwn(EmployeeDocument $document): StreamedResponse
    {
        return $this->download($document->employee, $document);
    }

    /**
     * The same file shown in place, for the view window -- PDFs and images
     * only, judged by the file's own bytes.
     */
    public function preview(Employee $employee, EmployeeDocument $document): StreamedResponse
    {
        $this->authorize('view', $employee);
        abort_unless($document->employee_id === $employee->id, 404);
        abort_unless(Storage::disk('local')->exists($document->file_path), 404);

        $contentType = $document->detectedPreviewContentType();

        abort_if($contentType === null, 404);

        return Storage::disk('local')->response(
            $document->file_path,
            $document->original_name,
            [
                'Content-Type' => $contentType,
                'X-Content-Type-Options' => 'nosniff',
                // No script, no same-origin access for images even if opened
                // directly. Not for PDFs -- Chrome refuses to render a PDF
                // served into a sandbox.
                ...EmployeeDocument::previewKindFor($contentType) === 'image'
                    ? ['Content-Security-Policy' => 'sandbox']
                    : [],
            ],
        );
    }

    public function previewOwn(EmployeeDocument $document): StreamedResponse
    {
        return $this->preview($document->employee, $document);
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
