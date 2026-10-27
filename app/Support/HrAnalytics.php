<?php

namespace App\Support;

use App\Enums\EducationLevel;
use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\EmployeeEducation;
use App\Models\EmployeeSalary;
use App\Models\LeaveRequest;
use App\Models\TimeEntry;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Workforce figures for the HR dashboard, overall or for one department.
 *
 * Only metrics the schema can actually answer live here. Regularization,
 * promotions, transfers, performance, discipline and separations all need
 * records this application does not keep yet, and a chart reading zero because
 * the data does not exist is worse than no chart at all.
 */
class HrAnalytics
{
    /**
     * The key every chart uses for the slice holding the people a figure
     * could not be worked out for. Shared so the breakdown page can resolve
     * a link back to the same group.
     */
    public const NOT_RECORDED = 'not-recorded';

    /** The key for staff with no department on file. */
    public const UNASSIGNED = 'unassigned';

    /**
     * Age distribution bands.
     *
     * Keyed by a slug rather than by the label: a slice links to its own
     * breakdown by key, so a URL already written down survives the label
     * being re-worded, and an en dash never has to survive a round trip
     * through a query string.
     *
     * The last band is open-ended and the first starts at zero, so every
     * recorded birthdate lands somewhere.
     *
     * @var array<string, array{label: string, min: int|float, max: int|float}>
     */
    public const AGE_BANDS = [
        'under-25' => ['label' => 'Under 25', 'min' => 0, 'max' => 24],
        '25-34' => ['label' => '25–34', 'min' => 25, 'max' => 34],
        '35-44' => ['label' => '35–44', 'min' => 35, 'max' => 44],
        '45-54' => ['label' => '45–54', 'min' => 45, 'max' => 54],
        '55-and-over' => ['label' => '55 and over', 'min' => 55, 'max' => PHP_INT_MAX],
    ];

    /**
     * Length-of-service bands, in whole months.
     *
     * @var array<string, array{label: string, min: int|float, max: int|float}>
     */
    public const TENURE_BANDS = [
        'under-1-year' => ['label' => 'Under 1 year', 'min' => 0, 'max' => 11],
        '1-2-years' => ['label' => '1–2 years', 'min' => 12, 'max' => 35],
        '3-5-years' => ['label' => '3–5 years', 'min' => 36, 'max' => 71],
        '5-plus-years' => ['label' => '5+ years', 'min' => 72, 'max' => PHP_INT_MAX],
    ];

    /**
     * Remaining-credit bands.
     *
     * Bounds sit one hundredth either side of the break because balances are
     * stored to two decimal places. At one hundredth, a 4.95 balance fell
     * through the gap between bands and was counted nowhere.
     *
     * @var array<string, array{label: string, min: int|float, max: int|float}>
     */
    public const LEAVE_BALANCE_BANDS = [
        'none-left' => ['label' => 'None left', 'min' => 0.0, 'max' => 0.0],
        'under-5-days' => ['label' => 'Under 5 days', 'min' => 0.01, 'max' => 4.99],
        '5-10-days' => ['label' => '5–10 days', 'min' => 5.0, 'max' => 10.0],
        'over-10-days' => ['label' => 'Over 10 days', 'min' => 10.01, 'max' => PHP_INT_MAX],
    ];

    /**
     * @return array<string, mixed>
     */
    public static function for(?int $departmentId = null): array
    {
        $employees = Employee::query()
            ->when($departmentId, fn ($query) => $query->where('department_id', $departmentId))
            ->with('user:id,name')
            ->get();

        // Every figure here is one of two kinds, and mixing them is how a
        // dashboard starts lying. A snapshot -- headcount, demographics,
        // tenure, credits owed, pay -- describes the people who work here
        // now, and must not count anyone who has left. A period figure --
        // hiring and departures, leave taken this year, the twelve-month
        // trends -- counts what happened while it was happening, and must
        // still include the people who have since gone.
        $current = $employees->filter(
            fn (Employee $employee): bool => ! $employee->employment_status->hasLeft()
        );

        return [
            'scope' => [
                'departmentId' => $departmentId,
                'departmentName' => $departmentId !== null
                    ? Department::find($departmentId)?->name
                    : null,
            ],
            'headline' => self::headline($current),
            'byDepartment' => self::byDepartment($departmentId),
            'demographics' => [
                'ageBands' => self::ageBands($current),
                'gender' => self::countBy($current, 'gender', 'Not recorded'),
                'civilStatus' => self::countBy($current, 'civil_status', 'Not recorded'),
                'education' => self::education($current),
            ],
            'tenure' => self::tenureBands($current),
            'leave' => self::leaveUtilization($employees),
            'leaveBalance' => self::leaveBalance($current),
            'leaveStatus' => self::leaveByStatus($employees),
            'hiringByQuarter' => self::hiringByQuarter($employees),
            'absences' => self::absences($current),
            'fileCompleteness' => self::fileCompleteness($current),
            'trends' => [
                'headcount' => self::headcountTrend($employees),
                'leaveByMonth' => self::leaveByMonth($employees),
            ],
            'pay' => self::pay($current, $employees),
        ];
    }

    /**
     * Hires and departures per quarter over the last eight.
     *
     * Departures are counted from separated_on -- the last day of
     * employment HR records, falling back to the day the status was changed
     * away from Active. Anyone marked inactive before that column existed has
     * no date and is charted nowhere rather than being assigned a quarter
     * they did not leave in.
     *
     * A departure is any ending, not only a resignation: the label on the
     * chart says "Departed" because hasLeft() covers termination and a
     * contract running out too.
     *
     * @param  Collection<int, Employee>  $employees
     * @return array{rows: list<array{label: string, hired: int, left: int}>, undatedDepartures: int}
     */
    private static function hiringByQuarter(Collection $employees): array
    {
        // CarbonInterface, not Carbon: the app runs on CarbonImmutable, so the
        // dates arriving off a model are not Illuminate\Support\Carbon.
        $quarterOf = fn (CarbonInterface $date): string => $date->year.'-'.$date->quarter;

        $hired = $employees
            ->filter(fn (Employee $e): bool => $e->hire_date !== null)
            ->groupBy(fn (Employee $e): string => $quarterOf($e->hire_date))
            ->map(fn (Collection $group): int => $group->count());

        $departed = $employees->filter(
            fn (Employee $e): bool => $e->employment_status->hasLeft()
        );

        $left = $departed
            ->filter(fn (Employee $e): bool => $e->separated_on !== null)
            ->groupBy(fn (Employee $e): string => $quarterOf($e->separated_on))
            ->map(fn (Collection $group): int => $group->count());

        $rows = collect(range(7, 0))
            ->map(function (int $quartersAgo) use ($hired, $left): array {
                $quarter = Carbon::today()->subQuarters($quartersAgo);
                $key = $quarter->year.'-'.$quarter->quarter;

                return [
                    'key' => $key,
                    'label' => 'Q'.$quarter->quarter.' '.$quarter->format('y'),
                    'hired' => (int) ($hired[$key] ?? 0),
                    'left' => (int) ($left[$key] ?? 0),
                ];
            })
            ->values()
            ->all();

        return [
            'rows' => $rows,
            // Surfaced in the UI rather than hidden: without it the chart
            // reads as "nobody left" when the dates are merely missing.
            'undatedDepartures' => $departed
                ->filter(fn (Employee $e): bool => $e->separated_on === null)
                ->count(),
        ];
    }

    /**
     * Unexplained absences per month over the last twelve.
     *
     * There is no roster, so an expected working day has to be assumed:
     * Monday to Friday, excluding holidays. A day counts as an absence only
     * when the employee was already hired, punched nothing, and had no
     * approved leave covering it -- so approved leave never reads as absence.
     *
     * @param  Collection<int, Employee>  $employees
     * @return array{rows: list<array{label: string, value: int}>, total: int}
     */
    private static function absences(Collection $employees): array
    {
        $today = Carbon::today();
        $start = $today->copy()->subMonths(11)->startOfMonth();

        $counts = collect(self::absenceDays($employees, $start, $today))
            ->countBy(fn (array $absence): string => substr($absence['date'], 0, 7));

        $rows = collect(range(11, 0))
            ->map(function (int $monthsAgo) use ($counts): array {
                $month = Carbon::today()->subMonths($monthsAgo);

                return [
                    'key' => $month->format('Y-m'),
                    'label' => $month->format('M'),
                    'value' => (int) ($counts[$month->format('Y-m')] ?? 0),
                ];
            })
            ->values()
            ->all();

        return ['rows' => $rows, 'total' => (int) $counts->sum()];
    }

    /**
     * Every working day in the range an employee neither punched nor had
     * approved leave for.
     *
     * The one definition of an absence in this application. The chart counts
     * these by month and the breakdown page lists them by name; two walks of
     * the calendar would drift the moment either was touched.
     *
     * @param  Collection<int, Employee>  $employees
     * @return list<array{employee: Employee, date: string}>
     */
    public static function absenceDays(Collection $employees, CarbonInterface $start, CarbonInterface $end): array
    {
        $staff = $employees->filter(fn (Employee $e): bool => $e->hire_date !== null);

        if ($staff->isEmpty()) {
            return [];
        }

        $userIds = $staff->pluck('user_id');

        $worked = TimeEntry::query()
            ->whereIn('user_id', $userIds)
            ->whereDate('work_date', '>=', $start)
            ->whereDate('work_date', '<=', $end)
            ->get(['user_id', 'work_date'])
            ->map(fn (TimeEntry $entry): string => $entry->user_id.'|'.$entry->work_date->toDateString())
            ->flip();

        $onLeave = LeaveRequest::query()
            ->whereIn('user_id', $userIds)
            ->where('status', LeaveStatus::Approved->value)
            ->whereDate('end_date', '>=', $start)
            ->get(['user_id', 'start_date', 'end_date']);

        $holidays = collect(HolidayService::forRange($start, $end))
            ->pluck('date')
            ->flip();

        // Day walking is done on Y-m-d strings, not Carbon instances. The app
        // runs on CarbonImmutable, where a `$cursor->addDay()` in a loop
        // condition never advances the cursor and hangs the request; string
        // dates make that mistake impossible and compare correctly anyway.
        $lastDate = $end->toDateString();

        // The expected working days, resolved once rather than per employee.
        $workdays = [];

        for ($date = $start->toDateString(); $date <= $lastDate; $date = self::nextDay($date)) {
            if (! Carbon::parse($date)->isWeekend() && ! $holidays->has($date)) {
                $workdays[] = $date;
            }
        }

        // Every date each employee has approved leave for, flattened to a set
        // so the inner loop is a lookup rather than a scan of their requests.
        $covered = [];

        foreach ($onLeave as $leave) {
            $end = $leave->end_date->toDateString();

            for ($date = $leave->start_date->toDateString(); $date <= $end; $date = self::nextDay($date)) {
                $covered[$leave->user_id.'|'.$date] = true;
            }
        }

        $absences = [];

        foreach ($staff as $employee) {
            $hiredOn = $employee->hire_date->toDateString();

            foreach ($workdays as $date) {
                if ($date < $hiredOn) {
                    continue;
                }

                $key = $employee->user_id.'|'.$date;

                if ($worked->has($key) || isset($covered[$key])) {
                    continue;
                }

                $absences[] = ['employee' => $employee, 'date' => $date];
            }
        }

        return $absences;
    }

    /**
     * The day after the given Y-m-d date, as a Y-m-d string.
     */
    private static function nextDay(string $date): string
    {
        return date('Y-m-d', strtotime($date.' +1 day'));
    }

    /**
     * Remaining leave credits across the workforce, in bands.
     *
     * Banded rather than listed per employee: the question a dashboard answers
     * is how many people are near zero or sitting on a large balance, not who
     * holds exactly 7.5 days.
     *
     * @param  Collection<int, Employee>  $employees
     * @return array{rows: list<array{label: string, value: int}>, totalBalance: float, averageBalance: float, accruedThisYear: float}
     */
    private static function leaveBalance(Collection $employees): array
    {
        $balances = $employees->map(fn (Employee $e): float => (float) $e->leave_balance);

        $counts = collect(self::LEAVE_BALANCE_BANDS)
            ->map(fn (array $band): int => $balances
                ->filter(fn (float $balance): bool => $balance >= $band['min'] && $balance <= $band['max'])
                ->count());

        return [
            // No unrecorded tail: every employee has a balance, even if it is
            // zero. A negative one falls outside every band and is charted
            // nowhere -- see the leaveBalanceBandKey() note.
            'rows' => self::bandRows(self::LEAVE_BALANCE_BANDS, $counts, 0),
            'totalBalance' => round((float) $balances->sum(), 2),
            'averageBalance' => $balances->isEmpty() ? 0.0 : round((float) $balances->avg(), 2),
            'accruedThisYear' => round((float) $employees->sum(fn (Employee $e): float => (float) $e->leave_accrued_ytd), 2),
        ];
    }

    /**
     * The credit band a balance falls in, or null when it falls outside them.
     *
     * A negative balance is outside every band: balances may be overdrawn
     * (see LeaveLedger), and folding a debt into "None left" would report
     * somebody who owes three days as somebody who has simply run out.
     */
    public static function leaveBalanceBandKey(Employee $employee): ?string
    {
        return self::bandKeyFor(self::LEAVE_BALANCE_BANDS, (float) $employee->leave_balance);
    }

    /**
     * Leave requests this year by outcome.
     *
     * Requests, not days: this is about how the queue is being decided, which
     * a day count would blur -- one 10-day approval is not ten decisions.
     *
     * @param  Collection<int, Employee>  $employees
     * @return array{rows: list<array{label: string, value: int}>, total: int}
     */
    private static function leaveByStatus(Collection $employees): array
    {
        $counts = LeaveRequest::query()
            ->whereIn('user_id', $employees->pluck('user_id'))
            ->whereYear('start_date', Carbon::today()->year)
            ->get()
            ->countBy(fn (LeaveRequest $leave): string => $leave->status->value);

        return [
            'rows' => $counts
                ->map(fn (int $value, string $status): array => [
                    'key' => $status,
                    'label' => LeaveStatus::from($status)->label(),
                    'value' => $value,
                ])
                ->sortByDesc('value')
                ->values()
                ->all(),
            'total' => (int) $counts->sum(),
        ];
    }

    /**
     * Current pay, its progression, and the equity comparisons.
     *
     * Medians rather than means throughout: one executive salary drags an
     * average far enough to make a pay gap look like the opposite of what it
     * is. Every figure states how many people it covers, because a "gap"
     * between groups of two and three is noise.
     *
     * What the company pays today covers current staff only. A departed
     * employee's last salary row stays in force forever -- nothing supersedes
     * it -- so counting them would hold the median at what the company paid
     * whoever last left.
     *
     * @param  Collection<int, Employee>  $current  Staff employed now
     * @param  Collection<int, Employee>  $everyone  Including those who left, for the trend
     * @return array<string, mixed>
     */
    private static function pay(Collection $current, Collection $everyone): array
    {
        // One query for every employee's history, then resolved in memory.
        // Calling currentSalary() per employee is a query each, which on a
        // dashboard is a query per head every page load.
        $latest = EmployeeSalary::query()
            ->whereIn('employee_id', $current->pluck('id'))
            ->whereDate('effective_date', '<=', now())
            ->orderBy('effective_date')
            ->orderBy('id')
            ->get()
            ->groupBy('employee_id')
            // Last wins: ordered ascending, so the newest in-force row.
            ->map(fn (Collection $rows): float => (float) $rows->last()->amount);

        $paid = $current
            ->filter(fn (Employee $e): bool => $latest->has($e->id))
            ->map(fn (Employee $e): array => [
                'employee' => $e,
                'amount' => $latest[$e->id],
            ])
            ->values();

        return [
            'covered' => $paid->count(),
            'total' => $current->count(),
            'median' => self::median($paid->pluck('amount')),
            'byGender' => self::medianBy($paid, 'gender'),
            'byDepartmentName' => self::medianByDepartment($paid),
            'progression' => self::payProgression($everyone),
        ];
    }

    /**
     * Median salary per month over the last twelve, across everyone on the
     * payroll at that point.
     *
     * Staff who left are in the earlier months and drop out from the month
     * they went -- a salary row is never closed off, so without that they
     * would be paid by this chart forever.
     *
     * @param  Collection<int, Employee>  $employees
     * @return list<array{label: string, value: int}>
     */
    private static function payProgression(Collection $employees): array
    {
        $salaries = EmployeeSalary::query()
            ->whereIn('employee_id', $employees->pluck('id'))
            ->orderBy('effective_date')
            ->get();

        $byId = $employees->keyBy('id');

        return collect(range(11, 0))
            ->map(function (int $monthsAgo) use ($salaries, $byId): array {
                $end = Carbon::today()->subMonths($monthsAgo)->endOfMonth();

                // The salary in force for each employee at that month's end.
                $inForce = $salaries
                    ->filter(fn (EmployeeSalary $s): bool => $s->effective_date->lessThanOrEqualTo($end)
                        && $byId->has($s->employee_id)
                        && ! self::hadLeftBy($byId[$s->employee_id], $end))
                    ->groupBy('employee_id')
                    ->map(fn (Collection $rows): float => (float) $rows->last()->amount);

                return [
                    'key' => $end->format('Y-m'),
                    'label' => $end->format('M'),
                    'value' => self::median($inForce->values()),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, array{employee: Employee, amount: float}>  $current
     * @return list<array{label: string, value: int, count: int}>
     */
    private static function medianBy(Collection $current, string $field): array
    {
        return $current
            ->groupBy(fn (array $row): string => filled($row['employee']->{$field})
                ? (string) $row['employee']->{$field}
                : 'Not recorded')
            ->map(fn (Collection $group, string $label): array => [
                'key' => $label === 'Not recorded' ? self::NOT_RECORDED : $label,
                'label' => $label,
                'value' => self::median($group->pluck('amount')),
                'count' => $group->count(),
            ])
            ->sortByDesc('value')
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, array{employee: Employee, amount: float}>  $current
     * @return list<array{key: string, label: string, value: int, count: int}>
     */
    private static function medianByDepartment(Collection $current): array
    {
        $names = Department::query()->pluck('name', 'id');

        return $current
            ->groupBy(fn (array $row): string => (string) ($row['employee']->department_id ?? self::UNASSIGNED))
            ->map(fn (Collection $group, string $key): array => [
                'key' => $key,
                'label' => $names[(int) $key] ?? 'Unassigned',
                'value' => self::median($group->pluck('amount')),
                'count' => $group->count(),
            ])
            ->sortByDesc('value')
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, float>  $values
     */
    private static function median(Collection $values): int
    {
        if ($values->isEmpty()) {
            return 0;
        }

        $sorted = $values->sort()->values();
        $mid = intdiv($sorted->count(), 2);

        return (int) round($sorted->count() % 2 === 0
            ? ($sorted[$mid - 1] + $sorted[$mid]) / 2
            : $sorted[$mid]);
    }

    /**
     * Headcount at the end of each of the last twelve months.
     *
     * Hired on or before that month's end and not yet gone, so the line falls
     * when people leave. It used to be cumulative from hire dates alone and
     * could only ever rise, which read as growth in a month the company
     * shrank.
     *
     * Someone marked inactive before departures were dated has no
     * separated_on and is counted as still employed throughout. Guessing a
     * date would invent a fall in whichever month was guessed;
     * hiringByQuarter reports how many of them there are.
     *
     * @param  Collection<int, Employee>  $employees
     * @return list<array{label: string, value: int}>
     */
    private static function headcountTrend(Collection $employees): array
    {
        $hired = $employees
            ->filter(fn (Employee $e): bool => $e->hire_date !== null)
            ->sortBy('hire_date');

        return collect(range(11, 0))
            ->map(function (int $monthsAgo) use ($hired): array {
                $end = Carbon::today()->subMonths($monthsAgo)->endOfMonth();

                return [
                    'key' => $end->format('Y-m'),
                    'label' => $end->format('M'),
                    'value' => $hired
                        ->filter(fn (Employee $e): bool => $e->hire_date->lessThanOrEqualTo($end)
                            && ! self::hadLeftBy($e, $end))
                        ->count(),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Whether an employee had already left by the given date.
     *
     * False for anyone still employed and for a departure with no date on
     * file: an undated leaver is held in the count rather than dropped out of
     * it at an arbitrary point.
     */
    private static function hadLeftBy(Employee $employee, CarbonInterface $date): bool
    {
        return $employee->employment_status->hasLeft()
            && $employee->separated_on !== null
            && $employee->separated_on->lessThanOrEqualTo($date);
    }

    /**
     * Approved leave days per month over the last twelve months.
     *
     * Rounded rather than cast to int: a half day truncates to zero, and a
     * month whose only leave was a half day would chart as a month nobody
     * took leave in.
     *
     * @param  Collection<int, Employee>  $employees
     * @return list<array{label: string, value: float}>
     */
    private static function leaveByMonth(Collection $employees): array
    {
        $start = Carbon::today()->subMonths(11)->startOfMonth();

        $days = LeaveRequest::query()
            ->whereIn('user_id', $employees->pluck('user_id'))
            ->where('status', LeaveStatus::Approved->value)
            ->whereDate('start_date', '>=', $start)
            ->get()
            ->groupBy(fn (LeaveRequest $leave): string => $leave->start_date->format('Y-m'))
            ->map(fn (Collection $group): float => round((float) $group->sum('days'), 2));

        return collect(range(11, 0))
            ->map(function (int $monthsAgo) use ($days): array {
                $month = Carbon::today()->subMonths($monthsAgo);

                return [
                    'key' => $month->format('Y-m'),
                    'label' => $month->format('M'),
                    'value' => (float) ($days[$month->format('Y-m')] ?? 0),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, Employee>  $employees
     * @return array<string, mixed>
     */
    private static function headline(Collection $employees): array
    {
        $hired = $employees->filter(fn (Employee $e): bool => $e->hire_date !== null);

        $averageMonths = $hired->isEmpty()
            ? 0
            : $hired->avg(fn (Employee $e): float => $e->hire_date->diffInMonths(now()));

        return [
            'headcount' => $employees->count(),
            'averageTenureMonths' => (int) round($averageMonths),
            'averageTenureLabel' => self::tenureLabel((int) round($averageMonths)),
            // Stated so a tenure figure is never read as covering everyone when
            // it silently excludes staff with no hire date on file.
            'withHireDate' => $hired->count(),
        ];
    }

    /**
     * Headcount per department, largest first.
     *
     * Always every department, even when one is filtered -- the bar chart is
     * how you compare them, so narrowing it to a single bar defeats the point.
     *
     * @return list<array{label: string, value: int}>
     */
    private static function byDepartment(?int $departmentId): array
    {
        $counts = Employee::query()
            ->currentlyEmployed()
            ->selectRaw('department_id, count(*) as total')
            ->groupBy('department_id')
            ->pluck('total', 'department_id');

        return Department::query()
            ->orderBy('name')
            ->get()
            ->map(fn (Department $department): array => [
                'key' => (string) $department->id,
                'label' => $department->name,
                'value' => (int) ($counts[$department->id] ?? 0),
                'highlighted' => $department->id === $departmentId,
            ])
            ->sortByDesc('value')
            ->values()
            ->all();
    }

    /**
     * Age distribution in bands.
     *
     * Bands rather than generation names: the generational boundaries are US
     * conventions, informally defined, and would need relabelling as cohorts
     * age. An age range says the same thing and keeps saying it.
     *
     * The last band is open-ended and the first starts at zero, so every
     * recorded birthdate lands somewhere. Bounded bands silently dropped
     * anyone outside them -- a mistyped year vanished from the chart instead
     * of showing up as the bad data it is.
     *
     * @param  Collection<int, Employee>  $employees
     * @return list<array{label: string, value: int}>
     */
    private static function ageBands(Collection $employees): array
    {
        $ages = $employees
            ->filter(fn (Employee $e): bool => $e->birthdate !== null)
            ->map(fn (Employee $e): int => (int) $e->birthdate->age);

        $counts = collect(self::AGE_BANDS)->map(fn (array $band): int => $ages
            ->filter(fn (int $age): bool => $age >= $band['min'] && $age <= $band['max'])
            ->count());

        return self::bandRows(self::AGE_BANDS, $counts, $employees->count() - $ages->count());
    }

    /**
     * The age band a recorded birthdate falls in, or null when there is none.
     */
    public static function ageBandKey(Employee $employee): ?string
    {
        if ($employee->birthdate === null) {
            return null;
        }

        return self::bandKeyFor(self::AGE_BANDS, (int) $employee->birthdate->age);
    }

    /**
     * The band a value falls in, or null when it falls outside every band.
     *
     * @param  array<string, array{label: string, min: int|float, max: int|float}>  $bands
     */
    private static function bandKeyFor(array $bands, int|float $value): ?string
    {
        foreach ($bands as $key => $band) {
            if ($value >= $band['min'] && $value <= $band['max']) {
                return $key;
            }
        }

        return null;
    }

    /**
     * Band counts as chart rows, with the unrecorded tail appended.
     *
     * @param  array<string, array{label: string, min: int|float, max: int|float}>  $bands
     * @param  Collection<string, int>  $counts
     * @return list<array{key: string, label: string, value: int}>
     */
    private static function bandRows(array $bands, Collection $counts, int $unrecorded): array
    {
        $rows = $counts
            ->map(fn (int $value, string $key): array => [
                'key' => $key,
                'label' => $bands[$key]['label'],
                'value' => $value,
            ])
            ->values()
            ->all();

        if ($unrecorded > 0) {
            $rows[] = ['key' => self::NOT_RECORDED, 'label' => 'Not recorded', 'value' => $unrecorded];
        }

        return $rows;
    }

    /**
     * Highest educational attainment per employee.
     *
     * Counts the employee once at their highest level, not once per
     * qualification, or anyone with several degrees would skew every band.
     *
     * @param  Collection<int, Employee>  $employees
     * @return list<array{label: string, value: int}>
     */
    private static function education(Collection $employees): array
    {
        $order = array_column(EducationLevel::cases(), 'value');

        $highest = EmployeeEducation::query()
            ->whereIn('employee_id', $employees->pluck('id'))
            ->get()
            ->groupBy('employee_id')
            ->map(fn (Collection $rows): ?string => $rows
                ->pluck('level')
                ->filter()
                ->map(fn ($level): string => is_string($level) ? $level : $level->value)
                ->sortByDesc(fn (string $level): int => (int) array_search($level, $order, true))
                ->first());

        $rows = collect(EducationLevel::cases())
            ->map(fn (EducationLevel $level): array => [
                'key' => $level->value,
                'label' => $level->label(),
                'value' => $highest->filter(fn (?string $v): bool => $v === $level->value)->count(),
            ])
            ->values()
            ->all();

        $none = $employees->count() - $highest->filter()->count();

        if ($none > 0) {
            $rows[] = ['key' => self::NOT_RECORDED, 'label' => 'Not recorded', 'value' => $none];
        }

        return $rows;
    }

    /**
     * The highest education level on file per employee id, as enum values.
     *
     * Exposed because the breakdown page has to name the same level the chart
     * counted, and "highest" is a ranking this class already owns.
     *
     * @param  Collection<int, Employee>  $employees
     * @return Collection<int, ?string>
     */
    public static function highestEducationByEmployee(Collection $employees): Collection
    {
        $order = array_column(EducationLevel::cases(), 'value');

        return EmployeeEducation::query()
            ->whereIn('employee_id', $employees->pluck('id'))
            ->get()
            ->groupBy('employee_id')
            ->map(fn (Collection $rows): ?string => $rows
                ->pluck('level')
                ->filter()
                ->map(fn ($level): string => is_string($level) ? $level : $level->value)
                ->sortByDesc(fn (string $level): int => (int) array_search($level, $order, true))
                ->first());
    }

    /**
     * @param  Collection<int, Employee>  $employees
     * @return list<array{label: string, value: int}>
     */
    private static function tenureBands(Collection $employees): array
    {
        $counts = collect(self::TENURE_BANDS)
            ->map(fn (array $band, string $key): int => $employees
                ->filter(fn (Employee $e): bool => self::tenureBandKey($e) === $key)
                ->count());

        $unknown = $employees->filter(fn (Employee $e): bool => $e->hire_date === null)->count();

        return self::bandRows(self::TENURE_BANDS, $counts, $unknown);
    }

    /**
     * The tenure band an employee falls in, or null with no hire date on file.
     */
    public static function tenureBandKey(Employee $employee): ?string
    {
        if ($employee->hire_date === null) {
            return null;
        }

        return self::bandKeyFor(self::TENURE_BANDS, $employee->hire_date->diffInMonths(now()));
    }

    /**
     * Approved leave days taken this year, by type.
     *
     * Approved only: pending and rejected requests are not utilization.
     *
     * Days are filed days, not days charged to credits: this is how much
     * leave the workforce actually took, which stands whether or not HR
     * charged a holiday inside it. What it cost the balances is the credit
     * ledger's figure, not this one's.
     *
     * @param  Collection<int, Employee>  $employees
     * @return array{rows: list<array{label: string, value: float}>, totalDays: float}
     */
    private static function leaveUtilization(Collection $employees): array
    {
        $rows = LeaveRequest::query()
            ->whereIn('user_id', $employees->pluck('user_id'))
            ->where('status', LeaveStatus::Approved->value)
            ->whereYear('start_date', Carbon::today()->year)
            ->get()
            ->groupBy(fn (LeaveRequest $leave): string => $leave->leave_type->value)
            ->map(fn (Collection $group): float => round((float) $group->sum('days'), 2))
            ->sortDesc();

        return [
            'rows' => $rows
                ->map(fn (float $value, string $type): array => [
                    'key' => $type,
                    'label' => LeaveType::from($type)->label(),
                    'value' => $value,
                ])
                ->values()
                ->all(),
            'totalDays' => round((float) $rows->sum(), 2),
        ];
    }

    /**
     * How many staff have a submitted 201 File and a document on record.
     *
     * A blunt measure on purpose: it counts any upload and answers "whose file
     * is not complete", not "which document is missing". The per-type required
     * documents checklist lives in DocumentChecklist.
     *
     * @param  Collection<int, Employee>  $employees
     * @return array<string, mixed>
     */
    private static function fileCompleteness(Collection $employees): array
    {
        $total = $employees->count();

        $withDocuments = EmployeeDocument::query()
            ->whereIn('employee_id', $employees->pluck('id'))
            ->distinct('employee_id')
            ->count('employee_id');

        $submitted = $employees->filter(fn (Employee $e): bool => $e->file_submitted_at !== null)->count();

        return [
            'total' => $total,
            'submitted' => $submitted,
            'withDocuments' => $withDocuments,
            'submittedPercent' => $total > 0 ? (int) round($submitted / $total * 100) : 0,
            'withDocumentsPercent' => $total > 0 ? (int) round($withDocuments / $total * 100) : 0,
        ];
    }

    /**
     * @param  Collection<int, Employee>  $employees
     * @return list<array{label: string, value: int}>
     */
    private static function countBy(Collection $employees, string $field, string $emptyLabel): array
    {
        return $employees
            ->map(fn (Employee $e): string => filled($e->{$field}) ? (string) $e->{$field} : $emptyLabel)
            ->countBy()
            ->sortDesc()
            ->map(fn (int $value, string $label): array => [
                'key' => $label === $emptyLabel ? self::NOT_RECORDED : $label,
                'label' => $label,
                'value' => $value,
            ])
            ->values()
            ->all();
    }

    private static function tenureLabel(int $months): string
    {
        if ($months < 12) {
            return $months.' mo';
        }

        $years = intdiv($months, 12);
        $rest = $months % 12;

        return $rest === 0 ? $years.' yr' : $years.' yr '.$rest.' mo';
    }
}
