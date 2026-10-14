<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\DestroyEmployeeDocumentMarkRequest;
use App\Http\Requests\UpdateEmployeeDocumentMarkRequest;
use App\Models\DocumentType;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;

class EmployeeDocumentMarkController extends Controller
{
    /**
     * One mark per employee and document: marking again changes it.
     */
    public function update(UpdateEmployeeDocumentMarkRequest $request, Employee $employee, DocumentType $documentType): RedirectResponse
    {
        $employee->documentMarks()->updateOrCreate(
            ['document_type_id' => $documentType->id],
            ['kind' => $request->validated('kind'), 'marked_by' => $request->user()->id],
        );

        return back();
    }

    public function destroy(DestroyEmployeeDocumentMarkRequest $request, Employee $employee, DocumentType $documentType): RedirectResponse
    {
        $employee->documentMarks()->where('document_type_id', $documentType->id)->delete();

        return back();
    }
}
