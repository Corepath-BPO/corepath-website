<?php

namespace App\Support;

use App\Enums\DocumentMark;
use App\Enums\DocumentStatus;
use App\Models\DocumentType;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\EmployeeDocumentMark;
use Illuminate\Support\Collection;

/**
 * Which required documents each employee has handed in.
 *
 * The one reckoning the Documents grid, the Employees list, the Information
 * Sheet, its PDF and the staff "still to submit" list all read, so a document
 * cannot be in on one screen and missing on another.
 *
 * @phpstan-type ChecklistItem array{status: DocumentStatus, mark: EmployeeDocumentMark|null}
 * @phpstan-type ChecklistRow array{items: array<int, ChecklistItem>, submitted: int, applicable: int}
 */
class DocumentChecklist
{
    /**
     * @return Collection<int, DocumentType>
     */
    public static function requiredTypes(): Collection
    {
        return DocumentType::query()->required()->ordered()->get();
    }

    /**
     * @return ChecklistRow
     */
    public static function forEmployee(Employee $employee): array
    {
        return self::forEmployees(self::requiredTypes(), [$employee->id])[$employee->id];
    }

    /**
     * Three queries for any number of employees: the uploads by type, HR's
     * marks, and who made them.
     *
     * @param  Collection<int, DocumentType>  $types
     * @param  array<int, int>  $employeeIds
     * @return array<int, ChecklistRow>
     */
    public static function forEmployees(Collection $types, array $employeeIds): array
    {
        $typeIds = $types->modelKeys();

        $uploaded = EmployeeDocument::query()
            ->whereIn('employee_id', $employeeIds)
            ->whereIn('document_type_id', $typeIds)
            ->distinct()
            ->get(['employee_id', 'document_type_id'])
            ->groupBy('employee_id')
            ->map(fn (Collection $rows): array => $rows->pluck('document_type_id')->map(fn (mixed $id): int => (int) $id)->all());

        $marks = EmployeeDocumentMark::query()
            ->with('markedBy:id,name')
            ->whereIn('employee_id', $employeeIds)
            ->whereIn('document_type_id', $typeIds)
            ->get()
            ->groupBy('employee_id')
            ->map(fn (Collection $rows): Collection => $rows->keyBy('document_type_id'));

        $rows = [];

        foreach ($employeeIds as $employeeId) {
            $theirUploads = $uploaded->get($employeeId, []);
            $theirMarks = $marks->get($employeeId, collect());
            $items = [];

            foreach ($types as $type) {
                $mark = $theirMarks->get($type->id);

                $items[$type->id] = [
                    'status' => self::status(in_array($type->id, $theirUploads, true), $mark),
                    'mark' => $mark,
                ];
            }

            $statuses = array_column($items, 'status');

            $rows[$employeeId] = [
                'items' => $items,
                'submitted' => count(array_filter($statuses, fn (DocumentStatus $s): bool => $s->isSubmitted())),
                'applicable' => count(array_filter($statuses, fn (DocumentStatus $s): bool => $s !== DocumentStatus::NotApplicable)),
            ];
        }

        return $rows;
    }

    private static function status(bool $isUploaded, ?EmployeeDocumentMark $mark): DocumentStatus
    {
        return match (true) {
            $isUploaded => DocumentStatus::Uploaded,
            $mark?->kind === DocumentMark::Received => DocumentStatus::Received,
            $mark?->kind === DocumentMark::NotApplicable => DocumentStatus::NotApplicable,
            default => DocumentStatus::Missing,
        };
    }
}
