<?php

namespace App\Support;

use App\Models\DocumentType;
use App\Models\Employee;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class Employee201Pdf
{
    /**
     * Stream the employee's 201 File (Employee Information Sheet) as a PDF.
     */
    public static function stream(Employee $employee): Response
    {
        return Pdf::loadView('reports.pds', self::viewData($employee))
            ->setPaper('a4')
            ->stream('Employee-Information-Sheet-'.Str::slug((string) $employee->user?->name).'.pdf');
    }

    /**
     * Everything the printed sheet needs, split out so it can be rendered
     * and asserted on without going through DomPDF.
     *
     * @return array<string, mixed>
     */
    public static function viewData(Employee $employee): array
    {
        $employee->loadMissing([
            'user', 'department', 'position',
            'educations', 'workExperiences', 'trainings', 'eligibilities',
            'voluntaryWorks', 'children', 'references', 'skills',
        ]);

        $types = DocumentChecklist::requiredTypes();
        $checklist = DocumentChecklist::forEmployees($types, [$employee->id])[$employee->id];

        return [
            'employee' => $employee,
            'pds' => $employee->pdsRecord(),
            'logo' => self::brandLogo(),
            'photo' => self::employeePhoto($employee),
            // The wording as it stands now, plus what this employee actually
            // accepted. An uncertified file prints as such rather than
            // silently omitting the section.
            'declarationBlocks' => Declaration::blocks(),
            'declaration' => $employee->declarations()->with('acceptedBy')->first(),
            'documents' => $types->map(fn (DocumentType $type): array => [
                'name' => $type->name,
                'status' => $checklist['items'][$type->id]['status'],
            ])->all(),
        ];
    }

    private static function brandLogo(): ?string
    {
        $path = public_path('logo.png');

        return is_file($path)
            ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($path))
            : null;
    }

    private static function employeePhoto(Employee $employee): ?string
    {
        $photoPath = $employee->user?->photo_path;

        if ($photoPath === null) {
            return null;
        }

        $absolute = public_path(ltrim($photoPath, '/'));

        return is_file($absolute)
            ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($absolute))
            : null;
    }
}
