<?php

namespace App\Support;

use App\Enums\EvaluationStatus;
use App\Enums\KpiReviewStatus;
use App\Models\Award;
use App\Models\Employee;
use App\Models\EmployeeEducation;
use App\Models\EmployeeEligibility;
use App\Models\EmployeeSkill;
use App\Models\EmployeeTraining;
use App\Models\EmployeeWorkExperience;
use App\Models\PerformanceEvaluation;
use Carbon\CarbonInterface;

/**
 * HR's summary of one staff member, built only from data the 201 File
 * already holds. The Profile tab and the five-page PDF
 * both read this, so the two can never disagree.
 */
class EmployeeProfile
{
    /**
     * @return array<string, mixed>
     */
    public static function for(Employee $employee): array
    {
        $employee->loadMissing([
            'user', 'department', 'position', 'supervisor', 'pds',
            'educations', 'workExperiences', 'trainings', 'eligibilities', 'skills',
            'shiftAssignments.workShift',
        ]);

        // Every award, unpublished ones included: HR is looking at the
        // person, not at the public wall.
        $awards = $employee->awards()->get();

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
            ],
            'at_a_glance' => self::atAGlance($employee),
            'personal' => self::personal($employee),
            // The Information Sheet first: onboarding writes the employee's
            // copy once, the sheet is seeded from it and corrected after.
            'emergency_contact' => self::labelled([
                'Name' => $employee->pds?->emergency_contact_name ?? $employee->emergency_contact_name,
                'Phone' => $employee->pds?->emergency_contact_phone ?? $employee->emergency_contact_phone,
                'Relationship' => $employee->pds?->emergency_contact_relationship ?? $employee->emergency_contact_relationship,
            ]),
            'government_ids' => self::labelled([
                'SSS' => $employee->sss_number ?? $employee->pds?->sss_number,
                'PhilHealth' => $employee->philhealth_number ?? $employee->pds?->philhealth_number,
                'Pag-IBIG' => $employee->pagibig_number ?? $employee->pds?->pagibig_number,
                'TIN' => $employee->tin ?? $employee->pds?->tin,
            ]),
            // Sorted as the Information Sheet lists them.
            'skills' => $employee->skills
                ->sortBy('value')
                ->map(fn (EmployeeSkill $skill): string => $skill->value)
                ->values()
                ->all(),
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
     * The figures HR asks first: how long they have been here, the shift
     * they work today, their latest released results, and leave left.
     * Drafts are HR's work in progress, so only released reviews count.
     *
     * @return array<string, mixed>
     */
    private static function atAGlance(Employee $employee): array
    {
        $shift = $employee->shiftOn(now()->toDateString());

        $latestKpi = $employee->kpiReviews()
            ->where('status', '!=', KpiReviewStatus::Draft)
            ->whereNotNull('overall_score')
            ->inReviewOrder()
            ->first();

        // Either column: appraisals released before the percentage form carry
        // only the 1-5 score.
        $latestEvaluation = $employee->performanceEvaluations()
            ->where('status', '!=', EvaluationStatus::Draft)
            ->where(fn ($query) => $query->whereNotNull('overall_percent')->orWhereNotNull('overall_score'))
            ->inAppraisalOrder()
            ->first();

        return [
            'tenure' => $employee->tenureForHumans(),
            'schedule' => $shift === null ? null : ['name' => $shift->name, 'window' => $shift->window()],
            'latest_kpi' => $latestKpi === null ? null : self::result($latestKpi->periodLabel(), (float) $latestKpi->overall_score),
            'latest_evaluation' => $latestEvaluation === null ? null : self::appraisalResult($latestEvaluation),
            'leave_balance' => (float) $employee->leave_balance,
        ];
    }

    /**
     * @return array{period: string, score: float, band: string|null, display: string}
     */
    private static function result(string $period, float $score): array
    {
        return [
            'period' => $period,
            'score' => $score,
            'band' => KpiScoring::band($score),
            'display' => number_format($score, 2),
        ];
    }

    /**
     * An appraisal reads as a percentage with the form's bands, not on the
     * monthly 1-5 scale.
     *
     * @return array{period: string, score: float, band: string|null, display: string}
     */
    private static function appraisalResult(PerformanceEvaluation $evaluation): array
    {
        $percent = (float) $evaluation->overallPercent();

        return [
            'period' => $evaluation->periodLabel(),
            'score' => $percent,
            'band' => EvaluationScoring::bandFor($percent)['label'] ?? null,
            'display' => number_format($percent, 2).'%',
        ];
    }

    /**
     * Demographics. HR's own record first, the employee's 201 File (PDS)
     * where HR left a field blank.
     *
     * @return array<int, array{label: string, value: string|null}>
     */
    private static function personal(Employee $employee): array
    {
        $pds = $employee->pds;
        $sex = $employee->gender ?? $pds?->sex;
        $civilStatus = $employee->civil_status ?? $pds?->civil_status;

        return self::labelled([
            'Sex' => $sex === null ? null : ucfirst($sex),
            'Birthdate' => ($employee->birthdate ?? $pds?->date_of_birth)?->toFormattedDateString(),
            'Place of Birth' => $pds?->place_of_birth,
            'Civil Status' => $civilStatus === null ? null : ucfirst($civilStatus),
            'Citizenship' => $pds?->citizenship,
            'Religion' => $pds?->religion,
            'Height' => $pds?->height_m ? $pds->height_m.' m' : null,
            'Weight' => $pds?->weight_kg ? $pds->weight_kg.' kg' : null,
            'Blood Type' => $pds?->blood_type,
        ]);
    }

    /**
     * @param  array<string, string|null>  $values
     * @return array<int, array{label: string, value: string|null}>
     */
    private static function labelled(array $values): array
    {
        return collect($values)
            ->map(fn (?string $value, string $label): array => ['label' => $label, 'value' => filled($value) ? $value : null])
            ->values()
            ->all();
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
