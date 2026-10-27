<?php

namespace App\Support;

use App\Enums\EducationLevel;
use App\Enums\HrMetric;
use App\Enums\LeaveStatus;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeSalary;
use App\Models\LeaveRequest;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The records behind one slice of one HR chart.
 *
 * The dashboard answers "how many"; this answers "which ones". Every figure
 * that is worked out in two places eventually disagrees with itself, so
 * anything the chart decides -- which band a value falls in, who counts as
 * absent, whose salary is in force -- is asked of HrAnalytics rather than
 * worked out again here.
 *
 * The same split applies as on the dashboard: a snapshot lists the people who
 * work here now, a period lists what happened while it was happening and
 * therefore keeps the staff who have since left.
 */
class HrBreakdown
{
    /**
     * The most rows one page will render.
     *
     * A cap rather than pagination: the page is read to answer a question
     * about a slice, and a slice big enough to need a second page is one the
     * reader should narrow instead. The count above the table is never
     * capped, so the shortfall is always visible.
     */
    public const ROW_LIMIT = 500;

    /**
     * @return array{columns: list<array{key: string, label: string, align?: string}>, rows: list<array{id: string, href: ?string, cells: array<string, string>}>, total: int, limit: int}
     */
    public static function for(HrMetric $metric, ?string $bucket, ?int $departmentId): array
    {
        $resolved = match ($metric) {
            HrMetric::Department => self::byDepartment($bucket),
            HrMetric::Age => self::byAge($bucket, $departmentId),
            HrMetric::Tenure => self::byTenure($bucket, $departmentId),
            HrMetric::Education => self::byEducation($bucket, $departmentId),
            HrMetric::Gender => self::byField('gender', 'Gender', $bucket, $departmentId),
            HrMetric::CivilStatus => self::byField('civil_status', 'Civil status', $bucket, $departmentId),
            HrMetric::LeaveBalance => self::byLeaveBalance($bucket, $departmentId),
            HrMetric::Hiring => self::movements($bucket, $departmentId),
            HrMetric::Headcount => self::rosterAt($bucket, $departmentId),
            HrMetric::Absences => self::absences($bucket, $departmentId),
            HrMetric::LeaveType => self::leaves($bucket, $departmentId, 'type'),
            HrMetric::LeaveOutcome => self::leaves($bucket, $departmentId, 'status'),
            HrMetric::LeaveMonth => self::leaves($bucket, $departmentId, 'month'),
            HrMetric::PayGender => self::payByField('gender', 'Gender', $bucket, $departmentId),
            HrMetric::PayDepartment => self::payByDepartment($bucket, $departmentId),
            HrMetric::PayMonth => self::payAt($bucket, $departmentId),
        };

        return [
            'columns' => $resolved['columns'],
            'rows' => array_slice($resolved['rows'], 0, self::ROW_LIMIT),
            'total' => count($resolved['rows']),
            'limit' => self::ROW_LIMIT,
        ];
    }

    /**
     * The columns every roster-shaped list starts with.
     *
     * @return list<array{key: string, label: string, align?: string}>
     */
    private static function employeeColumns(): array
    {
        return [
            ['key' => 'name', 'label' => 'Employee'],
            ['key' => 'department', 'label' => 'Department'],
            ['key' => 'position', 'label' => 'Position'],
            ['key' => 'hired', 'label' => 'Hired'],
            ['key' => 'status', 'label' => 'Status'],
        ];
    }

    /**
     * Staff in scope, newest hires last so the list reads as a roster.
     *
     * @return Collection<int, Employee>
     */
    private static function staff(?int $departmentId, bool $currentOnly = true): Collection
    {
        return Employee::query()
            ->when($departmentId !== null, fn ($query) => $query->where('department_id', $departmentId))
            ->when($currentOnly, fn ($query) => $query->currentlyEmployed())
            ->with(['user:id,name', 'department:id,name', 'position:id,title'])
            ->get()
            ->sortBy(fn (Employee $employee): string => $employee->user?->name ?? '')
            ->values();
    }

    /**
     * @param  array<string, string>  $extra
     * @return array{id: string, href: ?string, cells: array<string, string>}
     */
    private static function employeeRow(Employee $employee, array $extra = []): array
    {
        return [
            'id' => 'employee-'.$employee->id,
            'href' => route('admin.staff.show', $employee),
            'cells' => [
                'name' => $employee->user?->name ?? 'No account',
                'department' => $employee->department?->name ?? 'Unassigned',
                'position' => $employee->position?->title ?? 'Unassigned',
                'hired' => self::date($employee->hire_date),
                'status' => $employee->employment_status->label(),
                ...$extra,
            ],
        ];
    }

    private static function date(?CarbonInterface $date): string
    {
        return $date?->format('M j, Y') ?? 'Not recorded';
    }

    /**
     * Peso, whole, as pay is quoted.
     */
    private static function money(float $amount): string
    {
        return '₱'.number_format($amount);
    }

    // --- Roster slices ---------------------------------------------------

    /**
     * @return array{columns: list<array<string, string>>, rows: list<array<string, mixed>>}
     */
    private static function byDepartment(?string $bucket): array
    {
        // Deliberately not narrowed by the dashboard's department filter: the
        // chart this comes from always plots every department, so the
        // department is the slice rather than the scope.
        $departmentId = $bucket !== null && $bucket !== HrAnalytics::UNASSIGNED ? (int) $bucket : null;

        $staff = self::staff($departmentId)
            ->when(
                $bucket === HrAnalytics::UNASSIGNED,
                fn (Collection $rows): Collection => $rows->filter(fn (Employee $e): bool => $e->department_id === null)
            );

        return [
            'columns' => self::employeeColumns(),
            'rows' => $staff->map(fn (Employee $e): array => self::employeeRow($e))->values()->all(),
        ];
    }

    /**
     * @return array{columns: list<array<string, string>>, rows: list<array<string, mixed>>}
     */
    private static function byAge(?string $bucket, ?int $departmentId): array
    {
        $rows = self::staff($departmentId)
            ->filter(fn (Employee $e): bool => self::matchesBand(HrAnalytics::ageBandKey($e), $bucket))
            ->map(fn (Employee $e): array => self::employeeRow($e, [
                'age' => $e->birthdate !== null ? (string) (int) $e->birthdate->age : 'Not recorded',
                'birthdate' => self::date($e->birthdate),
            ]))
            ->values()
            ->all();

        return [
            'columns' => [
                ...self::employeeColumns(),
                ['key' => 'birthdate', 'label' => 'Birthdate'],
                ['key' => 'age', 'label' => 'Age', 'align' => 'right'],
            ],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{columns: list<array<string, string>>, rows: list<array<string, mixed>>}
     */
    private static function byTenure(?string $bucket, ?int $departmentId): array
    {
        $rows = self::staff($departmentId)
            ->filter(fn (Employee $e): bool => self::matchesBand(HrAnalytics::tenureBandKey($e), $bucket))
            ->map(fn (Employee $e): array => self::employeeRow($e, [
                'tenure' => $e->tenureForHumans() ?? 'Not recorded',
            ]))
            ->values()
            ->all();

        return [
            'columns' => [
                ...self::employeeColumns(),
                ['key' => 'tenure', 'label' => 'Tenure', 'align' => 'right'],
            ],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{columns: list<array<string, string>>, rows: list<array<string, mixed>>}
     */
    private static function byLeaveBalance(?string $bucket, ?int $departmentId): array
    {
        $rows = self::staff($departmentId)
            ->filter(fn (Employee $e): bool => $bucket === null
                || HrAnalytics::leaveBalanceBandKey($e) === $bucket)
            ->sortByDesc(fn (Employee $e): float => (float) $e->leave_balance)
            ->map(fn (Employee $e): array => self::employeeRow($e, [
                'balance' => number_format((float) $e->leave_balance, 2),
                'accrued' => number_format((float) $e->leave_accrued_ytd, 2),
            ]))
            ->values()
            ->all();

        return [
            'columns' => [
                ...self::employeeColumns(),
                ['key' => 'accrued', 'label' => 'Accrued this year', 'align' => 'right'],
                ['key' => 'balance', 'label' => 'Credits left', 'align' => 'right'],
            ],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{columns: list<array<string, string>>, rows: list<array<string, mixed>>}
     */
    private static function byEducation(?string $bucket, ?int $departmentId): array
    {
        $staff = self::staff($departmentId);
        $highest = HrAnalytics::highestEducationByEmployee($staff);

        $rows = $staff
            ->filter(function (Employee $employee) use ($bucket, $highest): bool {
                $level = $highest[$employee->id] ?? null;

                return $bucket === null
                    ? true
                    : ($bucket === HrAnalytics::NOT_RECORDED ? $level === null : $level === $bucket);
            })
            ->map(function (Employee $employee) use ($highest): array {
                $level = $highest[$employee->id] ?? null;

                return self::employeeRow($employee, [
                    'level' => $level !== null
                        ? EducationLevel::from($level)->label()
                        : 'Not recorded',
                ]);
            })
            ->values()
            ->all();

        return [
            'columns' => [
                ...self::employeeColumns(),
                ['key' => 'level', 'label' => 'Highest level'],
            ],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{columns: list<array<string, string>>, rows: list<array<string, mixed>>}
     */
    private static function byField(string $field, string $label, ?string $bucket, ?int $departmentId): array
    {
        $rows = self::staff($departmentId)
            ->filter(function (Employee $employee) use ($field, $bucket): bool {
                if ($bucket === null) {
                    return true;
                }

                return $bucket === HrAnalytics::NOT_RECORDED
                    ? blank($employee->{$field})
                    : (string) $employee->{$field} === $bucket;
            })
            ->map(fn (Employee $e): array => self::employeeRow($e, [
                'field' => filled($e->{$field}) ? (string) $e->{$field} : 'Not recorded',
            ]))
            ->values()
            ->all();

        return [
            'columns' => [...self::employeeColumns(), ['key' => 'field', 'label' => $label]],
            'rows' => $rows,
        ];
    }

    // --- Period slices ---------------------------------------------------

    /**
     * Joiners and departures, newest first.
     *
     * Staff who have left are the point of this one, so it reads the whole
     * employment history rather than the current roster.
     *
     * @return array{columns: list<array<string, string>>, rows: list<array<string, mixed>>}
     */
    private static function movements(?string $bucket, ?int $departmentId): array
    {
        $earliest = Carbon::today()->subQuarters(7)->startOfQuarter();
        $staff = self::staff($departmentId, currentOnly: false);
        $rows = [];

        foreach ($staff as $employee) {
            foreach ([['Hired', $employee->hire_date], ['Departed', $employee->separated_on]] as [$movement, $date]) {
                if ($date === null || $date->lessThan($earliest)) {
                    continue;
                }

                if ($movement === 'Departed' && ! $employee->employment_status->hasLeft()) {
                    continue;
                }

                $quarter = $date->year.'-'.$date->quarter;

                if ($bucket !== null && $quarter !== $bucket) {
                    continue;
                }

                $rows[] = [
                    ...self::employeeRow($employee, [
                        'movement' => $movement,
                        'quarter' => 'Q'.$date->quarter.' '.$date->format('y'),
                        'date' => self::date($date),
                    ]),
                    'id' => 'movement-'.$employee->id.'-'.strtolower($movement),
                ];
            }
        }

        usort($rows, fn (array $a, array $b): int => strcmp($b['cells']['date'], $a['cells']['date']));

        return [
            'columns' => [
                ['key' => 'movement', 'label' => 'Movement'],
                ['key' => 'date', 'label' => 'Date'],
                ['key' => 'quarter', 'label' => 'Quarter'],
                ...self::employeeColumns(),
            ],
            'rows' => $rows,
        ];
    }

    /**
     * Everyone on the payroll at the end of the given month.
     *
     * @return array{columns: list<array<string, string>>, rows: list<array<string, mixed>>}
     */
    private static function rosterAt(?string $bucket, ?int $departmentId): array
    {
        $end = self::monthEnd($bucket);

        $rows = self::staff($departmentId, currentOnly: false)
            ->filter(fn (Employee $e): bool => $e->hire_date !== null
                && $e->hire_date->lessThanOrEqualTo($end)
                && ! self::hadLeftBy($e, $end))
            ->map(fn (Employee $e): array => self::employeeRow($e, [
                'tenureThen' => $e->hire_date->diffInMonths($end).' mo',
            ]))
            ->values()
            ->all();

        return [
            'columns' => [
                ...self::employeeColumns(),
                ['key' => 'tenureThen', 'label' => 'Months served by then', 'align' => 'right'],
            ],
            'rows' => $rows,
        ];
    }

    /**
     * The absence register for one month, a row per missed working day.
     *
     * @return array{columns: list<array<string, string>>, rows: list<array<string, mixed>>}
     */
    private static function absences(?string $bucket, ?int $departmentId): array
    {
        $end = self::monthEnd($bucket);
        $start = $end->copy()->startOfMonth();
        $today = Carbon::today();

        // Never walk past today: a future working day nobody has reached yet
        // is not an absence, and the chart does not count one either.
        if ($end->greaterThan($today)) {
            $end = $today;
        }

        $days = $start->greaterThan($end)
            ? []
            : HrAnalytics::absenceDays(self::staff($departmentId), $start, $end);

        $rows = collect($days)
            ->sortBy([
                fn (array $a): string => $a['employee']->user?->name ?? '',
                fn (array $a): string => $a['date'],
            ])
            ->map(fn (array $absence): array => [
                ...self::employeeRow($absence['employee'], [
                    'date' => Carbon::parse($absence['date'])->format('D, M j, Y'),
                ]),
                'id' => 'absence-'.$absence['employee']->id.'-'.$absence['date'],
            ])
            ->values()
            ->all();

        return [
            'columns' => [
                ['key' => 'date', 'label' => 'Absent on'],
                ['key' => 'name', 'label' => 'Employee'],
                ['key' => 'department', 'label' => 'Department'],
                ['key' => 'position', 'label' => 'Position'],
            ],
            'rows' => $rows,
        ];
    }

    /**
     * Leave requests, sliced by type, decision, or month.
     *
     * @param  'type'|'status'|'month'  $by
     * @return array{columns: list<array<string, string>>, rows: list<array<string, mixed>>}
     */
    private static function leaves(?string $bucket, ?int $departmentId, string $by): array
    {
        $staff = self::staff($departmentId, currentOnly: false);
        $names = $staff->mapWithKeys(fn (Employee $e): array => [$e->user_id => $e]);

        $query = LeaveRequest::query()
            ->whereIn('user_id', $staff->pluck('user_id'))
            ->orderByDesc('start_date');

        // Each slice repeats the window its chart drew: utilization and
        // outcomes are this year, the monthly trend is the last twelve
        // months. A list drawn over a different window than the bar it was
        // clicked from is the bug this page exists to avoid.
        match ($by) {
            'type' => $query
                ->where('status', LeaveStatus::Approved->value)
                ->whereYear('start_date', Carbon::today()->year)
                ->when($bucket !== null, fn ($q) => $q->where('leave_type', $bucket)),
            'status' => $query
                ->whereYear('start_date', Carbon::today()->year)
                ->when($bucket !== null, fn ($q) => $q->where('status', $bucket)),
            'month' => $query
                ->where('status', LeaveStatus::Approved->value)
                ->whereDate('start_date', '>=', Carbon::today()->subMonths(11)->startOfMonth())
                ->when($bucket !== null, fn ($q) => $q
                    ->whereBetween('start_date', [
                        self::monthEnd($bucket)->copy()->startOfMonth(),
                        self::monthEnd($bucket),
                    ])),
        };

        $rows = $query->get()
            ->map(function (LeaveRequest $leave) use ($names): array {
                $employee = $names[$leave->user_id] ?? null;

                return [
                    'id' => 'leave-'.$leave->id,
                    // The employee's record, not the leave queue: the queue
                    // cannot be filtered to one request, so linking there
                    // would hand the reader the same list they came from.
                    'href' => $employee !== null ? route('admin.staff.show', $employee) : null,
                    'cells' => [
                        'name' => $employee?->user?->name ?? 'Unknown',
                        'department' => $employee?->department?->name ?? 'Unassigned',
                        'type' => $leave->leave_type->label(),
                        'dates' => $leave->start_date->format('M j').' – '.$leave->end_date->format('M j, Y'),
                        // Filed days, matching the chart: what it cost the
                        // balance is charged_days, which is a different figure.
                        'days' => number_format((float) $leave->days, 2),
                        'status' => $leave->status->label(),
                        // Only an approval carries one, so a dash here is
                        // "no decision to be paid on", not "unpaid".
                        'pay' => $leave->pay_status?->label() ?? '—',
                    ],
                ];
            })
            ->all();

        return [
            'columns' => [
                ['key' => 'name', 'label' => 'Employee'],
                ['key' => 'department', 'label' => 'Department'],
                ['key' => 'type', 'label' => 'Type'],
                ['key' => 'dates', 'label' => 'Dates'],
                ['key' => 'days', 'label' => 'Days filed', 'align' => 'right'],
                ['key' => 'status', 'label' => 'Decision'],
                ['key' => 'pay', 'label' => 'Pay'],
            ],
            'rows' => $rows,
        ];
    }

    // --- Pay slices ------------------------------------------------------

    /**
     * @return array{columns: list<array<string, string>>, rows: list<array<string, mixed>>}
     */
    private static function payByField(string $field, string $label, ?string $bucket, ?int $departmentId): array
    {
        $staff = self::staff($departmentId)->filter(function (Employee $employee) use ($field, $bucket): bool {
            if ($bucket === null) {
                return true;
            }

            return $bucket === HrAnalytics::NOT_RECORDED
                ? blank($employee->{$field})
                : (string) $employee->{$field} === $bucket;
        });

        return self::payRows($staff, Carbon::today(), [
            ['key' => 'field', 'label' => $label],
        ], fn (Employee $e): array => ['field' => filled($e->{$field}) ? (string) $e->{$field} : 'Not recorded']);
    }

    /**
     * @return array{columns: list<array<string, string>>, rows: list<array<string, mixed>>}
     */
    private static function payByDepartment(?string $bucket, ?int $departmentId): array
    {
        $staff = self::staff($departmentId)->filter(function (Employee $employee) use ($bucket): bool {
            if ($bucket === null) {
                return true;
            }

            return $bucket === HrAnalytics::UNASSIGNED
                ? $employee->department_id === null
                : (string) $employee->department_id === $bucket;
        });

        return self::payRows($staff, Carbon::today(), [], fn (Employee $e): array => []);
    }

    /**
     * The payroll as it stood at the end of one month.
     *
     * @return array{columns: list<array<string, string>>, rows: list<array<string, mixed>>}
     */
    private static function payAt(?string $bucket, ?int $departmentId): array
    {
        $end = self::monthEnd($bucket);

        $staff = self::staff($departmentId, currentOnly: false)
            ->filter(fn (Employee $e): bool => ! self::hadLeftBy($e, $end));

        return self::payRows($staff, $end, [], fn (Employee $e): array => []);
    }

    /**
     * Staff with the salary in force on the given date, best paid first.
     *
     * Only the people who have one: the chart's median is taken over the
     * salaries on record, and padding the list with staff who have no salary
     * row would make it disagree with the group size the chart printed.
     *
     * @param  Collection<int, Employee>  $staff
     * @param  list<array{key: string, label: string, align?: string}>  $extraColumns
     * @param  callable(Employee): array<string, string>  $extraCells
     * @return array{columns: list<array<string, string>>, rows: list<array<string, mixed>>}
     */
    private static function payRows(Collection $staff, CarbonInterface $on, array $extraColumns, callable $extraCells): array
    {
        $inForce = EmployeeSalary::query()
            ->whereIn('employee_id', $staff->pluck('id'))
            ->whereDate('effective_date', '<=', $on)
            ->orderBy('effective_date')
            ->orderBy('id')
            ->get()
            ->groupBy('employee_id')
            // Last wins: ordered ascending, so the newest in-force row.
            ->map(fn (Collection $rows): EmployeeSalary => $rows->last());

        $rows = $staff
            ->filter(fn (Employee $e): bool => $inForce->has($e->id))
            ->sortByDesc(fn (Employee $e): float => (float) $inForce[$e->id]->amount)
            ->map(fn (Employee $e): array => self::employeeRow($e, [
                'pay' => self::money((float) $inForce[$e->id]->amount),
                'effective' => self::date($inForce[$e->id]->effective_date),
                ...$extraCells($e),
            ]))
            ->values()
            ->all();

        return [
            'columns' => [
                ...self::employeeColumns(),
                ...$extraColumns,
                ['key' => 'effective', 'label' => 'In force since'],
                ['key' => 'pay', 'label' => 'Monthly pay', 'align' => 'right'],
            ],
            'rows' => $rows,
        ];
    }

    // --- Shared resolution ------------------------------------------------

    /**
     * Whether a resolved band key answers the bucket that was asked for.
     *
     * A null key means the value the band was worked out from is missing,
     * which is the "Not recorded" slice rather than no slice at all.
     */
    private static function matchesBand(?string $key, ?string $bucket): bool
    {
        if ($bucket === null) {
            return true;
        }

        return $bucket === HrAnalytics::NOT_RECORDED ? $key === null : $key === $bucket;
    }

    /**
     * The last day of the Y-m bucket, defaulting to this month.
     */
    private static function monthEnd(?string $bucket): Carbon
    {
        if ($bucket === null || preg_match('/^\d{4}-\d{2}$/', $bucket) !== 1) {
            return Carbon::today()->endOfMonth();
        }

        return Carbon::createFromFormat('Y-m-d', $bucket.'-01')->endOfMonth();
    }

    /**
     * Mirrors HrAnalytics: an undated leaver is held in the count rather than
     * dropped out of it at an arbitrary point.
     */
    private static function hadLeftBy(Employee $employee, CarbonInterface $date): bool
    {
        return $employee->employment_status->hasLeft()
            && $employee->separated_on !== null
            && $employee->separated_on->lessThanOrEqualTo($date);
    }
}
