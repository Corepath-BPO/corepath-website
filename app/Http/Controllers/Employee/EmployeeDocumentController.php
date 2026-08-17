<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEmployeeDocumentRequest;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeDocumentController extends Controller
{
    public function store(StoreEmployeeDocumentRequest $request, ?Employee $employee = null): RedirectResponse
    {
        $employee ??= $request->user()->employee;
        $this->authorize('update', $employee);

        $file = $request->file('file');

        $employee->documents()->create([
            'category' => $request->validated('category'),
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
