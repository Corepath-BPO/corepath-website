<?php

namespace App\Support;

use App\Enums\AppointmentStatus;
use App\Enums\EducationLevel;
use App\Enums\LdType;
use App\Models\DocumentType;
use App\Models\Employee;
use App\Models\EmployeeChangeRequest;
use App\Models\EmployeeDocument;
use App\Models\EmployeeEducation;
use App\Models\EmployeeFileLog;
use App\Models\EmployeeTraining;
use App\Models\EmployeeTrainingCertificate;
use DateTimeInterface;

class EmployeeFilePayload
{
    /**
     * Build the full 201-file prop tree shared by the self-service and admin pages.
     *
     * @param  'self'|'admin'  $mode  Which endpoint set the frontend should post to.
     * @return array<string, mixed>
     */
    public static function for(Employee $employee, bool $canEdit, string $mode = 'self'): array
    {
        $employee->loadMissing([
            'user', 'educations', 'workExperiences', 'trainings.certificates',
            'eligibilities', 'voluntaryWorks', 'children', 'references', 'skills', 'documents.documentType',
        ]);

        $pds = $employee->pdsRecord();

        $latestDeclaration = $employee->declarations()->first();

        return [
            'canEdit' => $canEdit,
            // Drives the read-only view and the submit step. Staff lose edit
            // rights once submitted; admins keep them, so canEdit alone cannot
            // tell the frontend whether the file has been declared.
            'submission' => [
                'submittedAt' => $employee->file_submitted_at?->toIso8601String(),
                'isSubmitted' => $employee->hasSubmittedFile(),
                'declaredVersion' => $latestDeclaration?->version,
                'declaredAt' => $latestDeclaration?->accepted_at?->toIso8601String(),
            ],
            'declaration' => [
                'version' => Declaration::VERSION,
                'blocks' => Declaration::blocks(),
                'acknowledgment' => Declaration::acknowledgment(),
            ],
            'employee' => [
                'id' => $employee->id,
                'name' => $employee->user?->name,
            ],
            // Reading the attribute directly returns the cast Carbon rather than
            // the formatted value toArray() would give, and Carbon JSON-encodes
            // to a UTC ISO string. A native date input rejects that outright, so
            // the field renders blank and a stored birthdate looks unsaved. The
            // UTC conversion also shifts the date: in Asia/Manila (UTC+8),
            // midnight becomes 16:00 on the *previous* day.
            'pds' => collect($pds->getFillable())
                ->mapWithKeys(function (string $field) use ($pds): array {
                    $value = $pds->{$field};

                    return [$field => $value instanceof DateTimeInterface
                        ? $value->format('Y-m-d')
                        : $value];
                })
                ->all(),
            'educations' => $employee->educations
                ->sortByDesc('period_to')
                ->sortByDesc(fn (EmployeeEducation $education): int => (int) array_search($education->level, EducationLevel::cases(), true))
                ->values(),
            'workExperiences' => $employee->workExperiences
                ->sortByDesc('date_from')
                ->sortByDesc('is_current')
                ->values(),
            'trainings' => self::trainings($employee, $mode),
            'eligibilities' => $employee->eligibilities->sortByDesc('exam_date')->values(),
            'voluntaryWorks' => $employee->voluntaryWorks->sortByDesc('date_from')->values(),
            'children' => $employee->children->sortBy('date_of_birth')->values(),
            'references' => $employee->references->sortBy('name')->values(),
            'skills' => $employee->skills->sortBy('value')->values(),
            'documents' => self::documents($employee, $mode),
            'checklist' => self::checklist($employee, $mode),
            // Audit trail. Shown to the employee too: the file is about them,
            // and HR edits it on their behalf, so they should be able to see
            // what changed without asking.
            'history' => $employee->fileLogs()->with('user:id,name')->limit(50)->get()
                ->map(fn (EmployeeFileLog $log): array => [
                    'id' => $log->id,
                    'section' => $log->section,
                    'action' => $log->action,
                    'subject' => $log->subject,
                    'changes' => $log->changes,
                    'by' => $log->user?->name,
                    'at' => $log->created_at?->diffForHumans(),
                ])
                ->values(),
            'changeRequests' => $employee->changeRequests()->with('reviewedBy:id,name')->limit(20)->get()
                ->map(fn (EmployeeChangeRequest $changeRequest): array => [
                    'id' => $changeRequest->id,
                    'section' => $changeRequest->section,
                    'body' => $changeRequest->body,
                    'status' => $changeRequest->status->value,
                    'statusLabel' => $changeRequest->status->label(),
                    'reviewNote' => $changeRequest->review_note,
                    'reviewedBy' => $changeRequest->reviewedBy?->name,
                    'attachmentName' => $changeRequest->attachment_name,
                    'createdAt' => $changeRequest->created_at?->diffForHumans(),
                ])
                ->values(),
            'options' => [
                'educationLevels' => self::enumOptions(EducationLevel::cases()),
                'appointmentStatuses' => self::enumOptions(AppointmentStatus::cases()),
                'ldTypes' => self::enumOptions(LdType::cases()),
                'documentTypes' => DocumentType::query()->ordered()->get()
                    ->map(fn (DocumentType $type): array => ['value' => (string) $type->id, 'label' => $type->name])
                    ->all(),
            ],
            'endpoints' => self::endpoints($employee, $mode),
        ];
    }

    /**
     * Documents with per-item download/delete URLs resolved for the active mode.
     *
     * @param  'self'|'admin'  $mode
     * @return array<int, array<string, mixed>>
     */
    private static function documents(Employee $employee, string $mode): array
    {
        $prefix = $mode === 'admin' ? 'admin.staff.' : 'my.';

        return $employee->documents
            ->sortByDesc('created_at')
            ->values()
            ->map(function (EmployeeDocument $document) use ($employee, $prefix, $mode): array {
                $params = $mode === 'admin'
                    ? ['employee' => $employee, 'document' => $document]
                    : ['document' => $document];

                return [
                    'id' => $document->id,
                    'document_type_id' => $document->document_type_id,
                    'type_name' => $document->documentType?->name ?? 'Unfiled',
                    'title' => $document->title,
                    'original_name' => $document->original_name,
                    'size' => $document->size,
                    'uploaded_at' => $document->created_at?->toFormattedDateString(),
                    'download_url' => route($prefix.'documents.download', $params, absolute: false),
                    'preview_url' => route($prefix.'documents.preview', $params, absolute: false),
                    'preview_kind' => $document->previewKind(),
                    'delete_url' => route($prefix.'documents.destroy', $params, absolute: false),
                    'update_url' => $mode === 'admin'
                        ? route('admin.staff.documents.update', $params, absolute: false)
                        : null,
                ];
            })
            ->all();
    }

    /**
     * Training rows, each with its certificates and their view, download
     * and delete URLs resolved for the active mode.
     *
     * @param  'self'|'admin'  $mode
     * @return list<array<string, mixed>>
     */
    private static function trainings(Employee $employee, string $mode): array
    {
        $prefix = $mode === 'admin' ? 'admin.staff.trainings.' : 'my.trainings.';
        $base = $mode === 'admin' ? ['employee' => $employee] : [];

        return $employee->trainings
            ->sortByDesc('date_from')
            ->map(fn (EmployeeTraining $training): array => [
                ...$training->withoutRelations()->toArray(),
                'certificates_url' => route($prefix.'certificates.store', [...$base, 'training' => $training], absolute: false),
                'certificates' => $training->certificates
                    ->map(function (EmployeeTrainingCertificate $certificate) use ($prefix, $base, $training): array {
                        $params = [...$base, 'training' => $training, 'certificate' => $certificate];

                        return [
                            'id' => $certificate->id,
                            'original_name' => $certificate->original_name,
                            'size' => $certificate->size,
                            'uploaded_at' => $certificate->created_at?->toFormattedDateString(),
                            'download_url' => route($prefix.'certificates.download', $params, absolute: false),
                            'preview_url' => route($prefix.'certificates.preview', $params, absolute: false),
                            'preview_kind' => $certificate->previewKind(),
                            'delete_url' => route($prefix.'certificates.destroy', $params, absolute: false),
                        ];
                    })
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * The required documents and where each stands, for the Information
     * Sheet's checklist. Admins get the endpoint that marks or unmarks one.
     *
     * @param  'self'|'admin'  $mode
     * @return list<array{document_type_id: int, name: string, status: string, status_label: string, marked_by: string|null, marked_at: string|null, mark_url: string|null}>
     */
    private static function checklist(Employee $employee, string $mode): array
    {
        $types = DocumentChecklist::requiredTypes();
        $row = DocumentChecklist::forEmployees($types, [$employee->id])[$employee->id];

        return $types->map(function (DocumentType $type) use ($row, $employee, $mode): array {
            $item = $row['items'][$type->id];
            $isMarked = $item['status']->isHrMark();

            return [
                'document_type_id' => $type->id,
                'name' => $type->name,
                'status' => $item['status']->value,
                'status_label' => $item['status']->label(),
                'marked_by' => $isMarked ? $item['mark']?->markedBy?->name : null,
                'marked_at' => $isMarked ? $item['mark']?->updated_at?->toFormattedDateString() : null,
                'mark_url' => $mode === 'admin'
                    ? route('admin.staff.document-marks.update', [$employee, $type], absolute: false)
                    : null,
            ];
        })->values()->all();
    }

    /**
     * Collection endpoints the frontend posts to. The RepeatingSection builds
     * item URLs as "{base}/{id}". Admin routes carry the {employee} binding.
     *
     * @param  'self'|'admin'  $mode
     * @return array<string, string>
     */
    private static function endpoints(Employee $employee, string $mode): array
    {
        $sections = [
            'pds' => 'pds.update',
            'educations' => 'educations.store',
            'workExperiences' => 'work-experiences.store',
            'trainings' => 'trainings.store',
            'eligibilities' => 'eligibilities.store',
            'voluntaryWorks' => 'voluntary-works.store',
            'children' => 'children.store',
            'references' => 'references.store',
            'skills' => 'skills.store',
            'documents' => 'documents.store',
        ];

        $prefix = $mode === 'admin' ? 'admin.staff.' : 'my.';
        $params = $mode === 'admin' ? ['employee' => $employee] : [];

        return array_map(
            fn (string $name): string => route($prefix.$name, $params, absolute: false),
            $sections,
        );
    }

    /**
     * @param  array<int, EducationLevel|AppointmentStatus|LdType>  $cases
     * @return array<int, array{value: string, label: string}>
     */
    private static function enumOptions(array $cases): array
    {
        return array_map(
            fn (EducationLevel|AppointmentStatus|LdType $case): array => [
                'value' => $case->value,
                'label' => $case->label(),
            ],
            $cases,
        );
    }
}
