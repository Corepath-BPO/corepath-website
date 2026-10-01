<?php

namespace App\Support;

use App\Models\Award;
use App\Models\CompanyProfile;
use App\Models\Employee;
use App\Models\EmployeeEducation;
use App\Models\EmployeeEligibility;
use App\Models\EmployeeSkill;
use App\Models\EmployeeTraining;
use App\Models\EmployeeWorkExperience;
use Carbon\CarbonInterface;

/**
 * The employee profile: the 201 File read as a five-part summary, plus the
 * self-description fields. The screen and the PDF both read this, so the two
 * can never disagree.
 */
class EmployeeProfile
{
    /**
     * @return array<string, mixed>
     */
    public static function for(Employee $employee, bool $includeUnpublishedAwards): array
    {
        $employee->loadMissing([
            'user', 'department', 'position', 'supervisor', 'pds',
            'educations', 'workExperiences', 'trainings', 'eligibilities', 'skills',
        ]);

        $awards = $employee->awards()
            ->when(! $includeUnpublishedAwards, fn ($query) => $query->published())
            ->get();

        $coreValues = CompanyProfile::current()->core_values;

        return [
            'identity' => [
                'name' => $employee->displayName(),
                'photo' => $employee->user?->photo_path,
                'position' => $employee->position?->title,
                'department' => $employee->department?->name,
                'employee_number' => $employee->employee_number,
                'hire_date' => $employee->hire_date?->toFormattedDateString(),
                'employment_status' => $employee->employment_status->label(),
                'reports_to' => $employee->supervisor?->name,
                'email' => $employee->user?->email,
                'phone' => $employee->phone ?? $employee->pds?->mobile,
                'address' => $employee->address,
                'birthdate' => $employee->birthdate?->toFormattedDateString(),
                'civil_status' => $employee->civil_status === null ? null : ucfirst($employee->civil_status),
            ],
            'about_me' => $employee->about_me,
            'personal_quote' => $employee->personal_quote,
            'interests' => $employee->interests ?? [],
            'skills' => $employee->skills->map(fn (EmployeeSkill $skill): array => [
                'id' => $skill->id,
                'name' => $skill->value,
                'level' => $skill->level,
            ])->values()->all(),
            'core_values' => trim(strip_tags((string) $coreValues)) === '' ? null : $coreValues,
            'educations' => $employee->educations->map(fn (EmployeeEducation $education): array => [
                'id' => $education->id,
                'level' => $education->level?->label(),
                'school' => $education->school_name,
                'course' => $education->degree_course,
                'period' => self::yearRange($education->period_from, $education->period_to),
                'year_graduated' => $education->year_graduated,
                'honors' => $education->honors,
            ])->values()->all(),
            'work' => self::work($employee),
            'trainings' => $employee->trainings->map(fn (EmployeeTraining $training): array => [
                'id' => $training->id,
                'title' => $training->title,
                'period' => self::monthRange($training->date_from, $training->date_to),
                'hours' => $training->hours,
                'type' => $training->ld_type?->label(),
                'conducted_by' => $training->conducted_by,
            ])->values()->all(),
            'certificates' => $employee->eligibilities->map(fn (EmployeeEligibility $eligibility): array => [
                'id' => $eligibility->id,
                'title' => $eligibility->title,
                'rating' => $eligibility->rating,
                'license_number' => $eligibility->license_number,
                'valid_until' => $eligibility->validity_date?->toFormattedDateString(),
            ])->values()->all(),
            'awards' => $awards->map(fn (Award $award): array => [
                'id' => $award->id,
                'title' => $award->title(),
                'period' => $award->periodLabel(),
                'citation' => $award->citation,
                'is_published' => $award->is_published,
            ])->values()->all(),
            'honors' => $employee->educations
                ->filter(fn (EmployeeEducation $education): bool => filled($education->honors))
                ->map(fn (EmployeeEducation $education): array => [
                    'id' => $education->id,
                    'school' => $education->school_name,
                    'honors' => $education->honors,
                    'year' => $education->year_graduated,
                ])->values()->all(),
        ];
    }

    /**
     * The role held here first, then earlier jobs newest first.
     *
     * @return array<int, array<string, mixed>>
     */
    private static function work(Employee $employee): array
    {
        $current = $employee->position === null ? [] : [[
            'key' => 'current',
            'title' => $employee->position->title,
            'organization' => config('app.name'),
            'period' => ($employee->hire_date?->format('M Y') ?? '—').' – Present',
            'status' => $employee->employment_status->label(),
            'is_current_company' => true,
        ]];

        $previous = $employee->workExperiences
            ->sortByDesc(fn (EmployeeWorkExperience $experience): string => (string) $experience->date_from?->toDateString())
            ->map(fn (EmployeeWorkExperience $experience): array => [
                'key' => 'work-'.$experience->id,
                'title' => $experience->position_title,
                'organization' => $experience->organization,
                'period' => $experience->is_current
                    ? ($experience->date_from?->format('M Y') ?? '—').' – Present'
                    : self::monthRange($experience->date_from, $experience->date_to),
                'status' => $experience->appointment_status?->label(),
                'is_current_company' => false,
            ]);

        return [...$current, ...$previous->values()->all()];
    }

    private static function monthRange(?CarbonInterface $from, ?CarbonInterface $to): ?string
    {
        if ($from === null && $to === null) {
            return null;
        }

        return collect([$from?->format('M Y'), $to?->format('M Y')])->filter()->unique()->implode(' – ');
    }

    private static function yearRange(?int $from, ?int $to): ?string
    {
        return collect([$from, $to])->filter()->unique()->implode(' – ') ?: null;
    }
}
