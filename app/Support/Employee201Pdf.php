<?php

namespace App\Support;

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
        $employee->loadMissing([
            'user', 'department', 'position',
            'educations', 'workExperiences', 'trainings', 'eligibilities',
            'voluntaryWorks', 'children', 'references', 'skills',
        ]);

        $pds = $employee->pdsRecord();

        return Pdf::loadView('reports.pds', [
            'employee' => $employee,
            'pds' => $pds,
            'logo' => self::brandLogo(),
            'photo' => self::employeePhoto($employee),
            // The wording as it stands now, plus what this employee actually
            // accepted. An uncertified file prints as such rather than
            // silently omitting the section.
            'declarationBlocks' => Declaration::blocks(),
            'declaration' => $employee->declarations()->with('acceptedBy')->first(),
        ])->setPaper('a4')->stream('Employee-Information-Sheet-'.Str::slug((string) $employee->user?->name).'.pdf');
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
