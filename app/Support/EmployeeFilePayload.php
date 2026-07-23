<?php

namespace App\Support;

use App\Enums\AppointmentStatus;
use App\Enums\EducationLevel;
use App\Enums\LdType;
use App\Models\Employee;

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
            'user', 'educations', 'workExperiences', 'trainings',
            'eligibilities', 'voluntaryWorks', 'children', 'references', 'skills',
        ]);

        $pds = $employee->pdsRecord();

        return [
            'canEdit' => $canEdit,
            'employee' => [
                'id' => $employee->id,
                'name' => $employee->user?->name,
            ],
            'pds' => collect($pds->getFillable())
                ->mapWithKeys(fn (string $field): array => [$field => $pds->{$field}])
                ->all(),
            'educations' => $employee->educations->sortByDesc('period_to')->values(),
            'workExperiences' => $employee->workExperiences->sortByDesc('date_from')->values(),
            'trainings' => $employee->trainings->sortByDesc('date_from')->values(),
            'eligibilities' => $employee->eligibilities->sortByDesc('exam_date')->values(),
            'voluntaryWorks' => $employee->voluntaryWorks->sortByDesc('date_from')->values(),
            'children' => $employee->children->sortByDesc('date_of_birth')->values(),
            'references' => $employee->references->sortBy('name')->values(),
            'skills' => $employee->skills->sortBy('value')->values(),
            'options' => [
                'educationLevels' => self::enumOptions(EducationLevel::cases()),
                'appointmentStatuses' => self::enumOptions(AppointmentStatus::cases()),
                'ldTypes' => self::enumOptions(LdType::cases()),
            ],
            'endpoints' => self::endpoints($employee, $mode),
        ];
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
