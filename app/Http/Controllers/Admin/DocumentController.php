<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DocumentType;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Support\DocumentChecklist;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DocumentController extends Controller
{
    /**
     * HR's checklist sheet: current staff down the side, required documents
     * across the top, each cell read from DocumentChecklist.
     */
    public function index(Request $request): Response
    {
        $onlyMissing = $request->boolean('missing');
        $types = DocumentChecklist::requiredTypes();

        $employees = Employee::query()
            ->currentlyEmployed()
            ->with(['user:id,name', 'pds:id,employee_id,surname,first_name,middle_name,name_extension'])
            ->get()
            ->sortBy(fn (Employee $employee): string => $employee->displayName(), SORT_NATURAL)
            ->values();

        $checklist = DocumentChecklist::forEmployees($types, $employees->modelKeys());

        $files = EmployeeDocument::query()
            ->whereIn('employee_id', $employees->modelKeys())
            ->whereIn('document_type_id', $types->modelKeys())
            ->get(['id', 'employee_id', 'document_type_id', 'original_name'])
            ->groupBy(['employee_id', 'document_type_id']);

        $rows = $employees
            ->map(function (Employee $employee) use ($types, $checklist, $files): array {
                $row = $checklist[$employee->id];

                return [
                    'id' => $employee->id,
                    'display_name' => $employee->displayName(),
                    'submitted' => $row['submitted'],
                    'applicable' => $row['applicable'],
                    'upload_url' => route('admin.staff.documents.store', $employee, absolute: false),
                    'cells' => $types->mapWithKeys(fn (DocumentType $type): array => [$type->id => [
                        'status' => $row['items'][$type->id]['status']->value,
                        'marked_by' => $row['items'][$type->id]['status']->isHrMark() ? $row['items'][$type->id]['mark']?->markedBy?->name : null,
                        'marked_at' => $row['items'][$type->id]['status']->isHrMark() ? $row['items'][$type->id]['mark']?->updated_at?->toFormattedDateString() : null,
                        'files' => collect($files->get($employee->id)?->get($type->id) ?? [])
                            ->map(fn (EmployeeDocument $document): array => [
                                'name' => $document->original_name,
                                'download_url' => route('admin.staff.documents.download', [$employee, $document], absolute: false),
                                'preview_url' => route('admin.staff.documents.preview', [$employee, $document], absolute: false),
                                'preview_kind' => $document->previewKind(),
                            ])
                            ->values()
                            ->all(),
                        'mark_url' => route('admin.staff.document-marks.update', [$employee, $type], absolute: false),
                    ]])->all(),
                ];
            })
            ->when($onlyMissing, fn ($rows) => $rows->filter(fn (array $row): bool => $row['submitted'] < $row['applicable']))
            ->values();

        return Inertia::render('admin/documents/Index', [
            'types' => $types->map(fn (DocumentType $type): array => ['id' => $type->id, 'name' => $type->name])->values(),
            'uploadTypes' => DocumentType::query()->ordered()->get()
                ->map(fn (DocumentType $type): array => ['value' => (string) $type->id, 'label' => $type->name])
                ->values(),
            'rows' => $rows,
            'onlyMissing' => $onlyMissing,
        ]);
    }
}
