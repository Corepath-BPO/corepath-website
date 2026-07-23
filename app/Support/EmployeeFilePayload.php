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
     * @return array<string, mixed>
     */
    public static function for(Employee $employee, bool $canEdit): array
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
        ];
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
