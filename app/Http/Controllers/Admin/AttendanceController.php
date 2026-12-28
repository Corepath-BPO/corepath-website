<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RestBreak;
use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\TimeEntry;
use App\Support\PunchSequence;
use App\Support\PunchSummary;
use App\Support\RestBreakPunches;
use App\Support\ShiftOvertime;
use App\Support\ShiftSchedule;
use App\Support\ShiftVariance;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceController extends Controller
{
    public function index(Request $request): Response
    {
        $date = $request->date('date');
        $search = trim((string) $request->string('search'));
        $status = in_array($request->query('status'), ['open', 'completed'], true) ? $request->query('status') : 'all';

        $filtered = fn ($query) => $query
            ->when($date, fn ($query) => $query->whereDate('work_date', $date))
            ->when($search !== '', fn ($query) => $this->matchingEmployee($query, $search));

        // Shifts still running, shown above the list on the first page only.
        //
        // They are fetched separately rather than sorted to the top, because
        // ordering by "is this shift open" needs a raw expression and a cursor
        // cannot page past one: the WHERE it builds ignores the raw term, and
        // rows then repeat across pages -- 15 rows came back as 24 in testing.
        //
        // Repeating them on every page was worse than the problem it solved:
        // paging to older records and still seeing today's open shifts at the
        // top reads as a broken sort rather than as a deliberate pin.
        $onFirstPage = $request->query('cursor') === null;

        $openEntries = $onFirstPage && $status !== 'completed'
            ? TimeEntry::query()
                ->with(['user:id,name', 'user.employee:id,user_id,employee_number', 'user.employee.pds:id,employee_id,surname,first_name,middle_name,name_extension'])
                ->tap($filtered)
                ->whereNotNull('clock_in_at')
                ->whereNull('clock_out_at')
                ->addSelect(['employee_sort_name' => Employee::displayNameQuery((new TimeEntry)->qualifyColumn('user_id'))])
                ->orderBy('employee_sort_name')
                ->orderByDesc('work_date')
                ->orderByDesc('id')
                ->get()
            : collect();

        // Resolved for the whole page at once: a lookup per row would be a
        // query per row, and the schedule in force depends on the work date
        // rather than on what the employee is on today.
        $openVariance = ShiftSchedule::varianceFor($openEntries);

        $open = $openEntries
            ->map(fn (TimeEntry $entry): array => $this->row($entry, $openVariance[$entry->id] ?? null))
            ->all();

        $entries = TimeEntry::query()
            ->with(['user:id,name', 'user.employee:id,user_id,employee_number', 'user.employee.pds:id,employee_id,surname,first_name,middle_name,name_extension'])
            ->tap($filtered)
            // Settled shifts only; the open ones are pinned above. Asking for
            // open shifts alone leaves this list deliberately empty.
            ->whereNotNull('clock_out_at')
            ->when($status === 'open', fn ($query) => $query->whereRaw('1 = 0'))
            // Sort before cursor pagination; id breaks ties between shifts.
            ->addSelect(['employee_sort_name' => Employee::displayNameQuery((new TimeEntry)->qualifyColumn('user_id'))])
            ->orderBy('employee_sort_name')
            ->orderByDesc('work_date')
            ->orderByDesc('id')
            ->cursorPaginate(50)
            ->withQueryString();

        $variance = ShiftSchedule::varianceFor(collect($entries->items()));
        $overtime = ShiftOvertime::forEntries(collect($entries->items()));

        $cursors = ['next' => $entries->nextPageUrl(), 'prev' => $entries->previousPageUrl()];

        $entries->through(fn (TimeEntry $entry): array => $this->row($entry, $variance[$entry->id] ?? null, $overtime[$entry->id] ?? null));

        return Inertia::render('admin/attendance/Index', [
            'date' => $date?->toDateString() ?? '',
            'filters' => ['search' => $search, 'status' => $status],
            'open' => $open,
            'entries' => $entries->items(),
            // Cursor rather than page numbers: attendance only grows, and an
            // offset page 40 has to count past every row before it. A cursor
            // also cannot skip or repeat a row when new punches land mid-browse.
            'cursors' => $cursors,
        ]);
    }

    /**
     * Narrow shifts to employees whose printed name, account name or employee
     * number contains the search -- the same name the list prints.
     *
     * @param  Builder<TimeEntry>  $query
     */
    private function matchingEmployee(Builder $query, string $search): void
    {
        $query->where(fn (Builder $matches) => $matches
            ->whereHas('user', fn (Builder $user) => $user->where('name', 'like', "%{$search}%"))
            ->orWhereHas('user.employee', fn (Builder $employee) => $employee->where('employee_number', 'like', "%{$search}%"))
            ->orWhere(Employee::displayNameQuery((new TimeEntry)->qualifyColumn('user_id')), 'like', "%{$search}%"));
    }

    /**
     * One attendance row as the table renders it.
     *
     * The variance is null on a day with no shift assigned, and on the extra
     * shifts of a day that already has one -- see ShiftSchedule. The UI must
     * say so rather than print zeros: an unscheduled day is not a day worked
     * perfectly.
     *
     * The overtime mark is null unless the shift's punches fall inside an
     * overtime request the employee filed -- see ShiftOvertime.
     *
     * @param  array<string, mixed>|null  $overtime
     * @return array<string, mixed>
     */
    private function row(TimeEntry $entry, ?ShiftVariance $variance = null, ?array $overtime = null): array
    {
        $entry->user->employee?->setRelation('user', $entry->user);

        return [
            'schedule' => $variance?->toArray(),
            'overtime' => $overtime,
            'id' => $entry->id,
            'employee_name' => $entry->user->employee?->displayName() ?? Str::upper($entry->user->name),
            'employee_number' => $entry->user->employee?->employee_number,
            'work_date' => $entry->work_date->toDateString(),
            'end_date' => $entry->endDate(),
            'clock_in_at' => $entry->clock_in_at?->format('g:i A'),
            'meal_break' => $entry->mealBreakSpan(),
            'morning_break' => $entry->restBreakSpan(RestBreak::Morning),
            'afternoon_break' => $entry->restBreakSpan(RestBreak::Afternoon),
            'clock_out_at' => $entry->clock_out_at?->format('g:i A'),
            'worked_minutes' => $entry->worked_minutes ?? $entry->calculateWorkedMinutes(),
            'status' => $entry->status(),
            // Dates and 24-hour times for the edit form.
            ...$entry->editorValues(),
            // Day-detail card data.
            'detail' => [
                'work_date' => $entry->work_date->toDateString(),
                'end_date' => $entry->endDate(),
                'worked_minutes' => $entry->worked_minutes ?? $entry->calculateWorkedMinutes(),
                'shift_minutes' => $entry->shiftMinutes(),
                'break_minutes' => $entry->breakMinutes(),
                'worked_seconds' => $entry->workedSeconds(),
                'shift_seconds' => $entry->shiftSeconds(),
                'break_seconds' => $entry->breakSeconds(),
                'meal_breaks' => $entry->meal_break_start_at !== null ? 1 : 0,
                'rest_breaks' => $entry->restBreakCount(),
                'rest_break_seconds' => $entry->restBreakSeconds(),
                'over_rest_break_minutes' => $entry->overRestBreakMinutes(),
                'punch_integrity' => $entry->punchIntegrity(),
                'geo_integrity' => null,
                'punches' => $entry->punches(),
            ],
        ];
    }

    public function update(Request $request, TimeEntry $timeEntry): RedirectResponse
    {
        $punches = ['clock_in', 'meal_break_start', 'meal_break_end', 'clock_out'];

        $validated = $request->validate(collect([...$punches, ...RestBreak::fields()])
            ->flatMap(fn (string $punch): array => [
                $punch => ['nullable', 'date_format:H:i'],
                "{$punch}_date" => ['nullable', 'date_format:Y-m-d'],
            ])
            ->all());

        $times = PunchSequence::build(
            $timeEntry->work_date,
            array_map(fn (string $punch): ?string => $validated[$punch] ?? null, $punches),
            array_map(fn (string $punch): ?string => $validated["{$punch}_date"] ?? null, $punches),
        );

        $shiftPunches = array_combine($punches, $times);
        $this->ensureChronological($shiftPunches);

        $restBreaks = RestBreakPunches::build($timeEntry->work_date, $shiftPunches['clock_in'], $validated);
        $problems = RestBreakPunches::problems($shiftPunches, $restBreaks);

        if ($problems !== []) {
            throw ValidationException::withMessages($problems);
        }

        [
            $timeEntry->clock_in_at,
            $timeEntry->meal_break_start_at,
            $timeEntry->meal_break_end_at,
            $timeEntry->clock_out_at,
        ] = $times;

        foreach ($restBreaks as $punch => $at) {
            $timeEntry->{"{$punch}_at"} = $at;
        }

        // The time clock dates a shift by the day it was punched in, so a
        // punch-in moved to another day takes the shift with it.
        if ($timeEntry->clock_in_at !== null) {
            $timeEntry->work_date = $timeEntry->clock_in_at->toDateString();
        }

        $timeEntry->worked_minutes = $timeEntry->clock_out_at !== null
            ? $timeEntry->calculateWorkedMinutes()
            : null;
        $timeEntry->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Attendance updated.')]);

        return back();
    }

    /**
     * Dated punches are placed exactly as typed, so nothing rolls them back
     * into order -- a punch-out dated before its punch-in has to be refused.
     *
     * @param  array<string, Carbon|null>  $punches
     */
    private function ensureChronological(array $punches): void
    {
        $previous = null;

        foreach ($punches as $field => $at) {
            if ($at === null) {
                continue;
            }

            if ($previous !== null && $at->lessThan($previous)) {
                throw ValidationException::withMessages([
                    $field => __('Punches must be in order: this one is earlier than the punch before it.'),
                ]);
            }

            $previous = $at;
        }
    }

    public function destroy(TimeEntry $timeEntry): RedirectResponse
    {
        $timeEntry->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Attendance record reset.')]);

        return back();
    }

    public function report(Request $request): Response
    {
        [$from, $to] = $this->reportRange($request);
        $rows = $this->reportRows($from, $to);

        return Inertia::render('admin/attendance/Report', [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'rows' => $rows->all(),
            'totals' => $this->reportTotals($rows),
        ]);
    }

    public function reportPdf(Request $request): HttpResponse
    {
        [$from, $to] = $this->reportRange($request);
        $rows = $this->reportRows($from, $to);

        $logoPath = public_path('logo.png');
        $logo = is_file($logoPath)
            ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($logoPath))
            : null;

        // Landscape: the punch detail runs to six columns, and portrait
        // squeezed the timestamps and device into unreadable wraps.
        $pdf = Pdf::loadView('reports/attendance', [
            'from' => $from,
            'to' => $to,
            'rows' => $rows->all(),
            'totals' => $this->reportTotals($rows),
            'logo' => $logo,
        ])->setPaper('a4', 'landscape');

        return $pdf->stream('Attendance-Report-'.$from->toDateString().'-to-'.$to->toDateString().'.pdf');
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function reportRange(Request $request): array
    {
        $from = Carbon::parse($request->date('from') ?? Carbon::today()->startOfMonth());
        $to = Carbon::parse($request->date('to') ?? Carbon::today());

        if ($from->greaterThan($to)) {
            [$from, $to] = [$to, $from];
        }

        return [$from->startOfDay(), $to->endOfDay()];
    }

    /**
     * Per-employee attendance summary for the range.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function reportRows(Carbon $from, Carbon $to): Collection
    {
        $all = TimeEntry::query()
            ->with(['user:id,name', 'user.employee:id,user_id,employee_number', 'user.employee.pds:id,employee_id,surname,first_name,middle_name,name_extension'])
            ->whereDate('work_date', '>=', $from)
            ->whereDate('work_date', '<=', $to)
            ->get();

        $variance = ShiftSchedule::varianceFor($all);
        $overtime = ShiftOvertime::forEntries($all);

        return $all
            ->groupBy('user_id')
            ->map(function (Collection $entries) use ($variance, $overtime): array {
                $user = $entries->first()->user;
                $user->employee?->setRelation('user', $user);
                // Distinct dates rather than rows. A day worked twice is still
                // one day present, and counting rows would also drag the
                // per-day average down to a per-shift average.
                $daysPresent = $entries
                    ->filter(fn (TimeEntry $e): bool => $e->clock_in_at !== null)
                    ->map(fn (TimeEntry $e): string => $e->work_date->toDateString())
                    ->unique()
                    ->count();

                $punches = PunchSummary::forEntries($entries);
                // The headline hours are the punch detail's own total, not a
                // second reckoning from worked_minutes. The two sat on the
                // same row disagreeing whenever a shift was still open: a
                // stored worked_minutes is null until the punch-out, while
                // the segment worked before the meal break has already
                // finished and is counted below.
                $worked = (int) round($punches['totals']['seconds'] / 60);

                // Only the days that had a shift to be judged against are
                // counted here, and the count is stated beside the totals --
                // a zero over four scheduled days and a zero over none are
                // different answers.
                $judged = $entries
                    ->map(fn (TimeEntry $entry): ?ShiftVariance => $variance[$entry->id] ?? null)
                    ->filter();

                return [
                    'employee_name' => $user->employee?->displayName() ?? Str::upper($user->name),
                    'employee_number' => $user->employee?->employee_number,
                    'days_present' => $daysPresent,
                    'total_minutes' => $worked,
                    'scheduled_days' => $judged->count(),
                    'late_minutes' => (int) $judged->sum(fn (ShiftVariance $v): int => $v->lateMinutes),
                    'over_break_minutes' => (int) $judged->sum(fn (ShiftVariance $v): int => $v->overBreakMinutes ?? 0),
                    'over_rest_break_minutes' => (int) $judged->sum(fn (ShiftVariance $v): int => $v->overRestBreakMinutes ?? 0),
                    'undertime_minutes' => (int) $judged->sum(fn (ShiftVariance $v): int => $v->undertimeMinutes ?? 0),
                    'days_late' => $judged->filter(fn (ShiftVariance $v): bool => $v->lateMinutes > 0)->count(),
                    'avg_minutes' => $daysPresent > 0 ? (int) round($worked / $daysPresent) : 0,
                    // Expanded on demand in the UI, so the summary reads as a
                    // summary until someone asks for the punches behind it.
                    // Each shift carries its own verdict here: the totals
                    // above say six minutes were lost somewhere in a
                    // fortnight, and only these rows say which night.
                    'punches' => $this->punchesWithSchedule($punches['rows'], $variance, $overtime),
                    'punch_totals' => $punches['totals'],
                ];
            })
            ->sortBy('employee_name')
            ->values();
    }

    /**
     * The punch detail with each shift judged against its own schedule.
     *
     * Only the segment that opened the shift carries the verdict. The rows
     * either side of a meal break are one shift, and repeating "10m late" on
     * the second would read as a second late arrival.
     *
     * A shift with no schedule says so rather than showing nothing: on this
     * report a blank cell is the continuation of the shift above it, and the
     * two must not look alike.
     *
     * @param  list<array<string, mixed>>  $rows
     *                                            The overtime mark rides on that same opening segment, for the same
     *                                            reason: one shift, said once.
     * @param  array<int, ShiftVariance>  $variance
     * @param  array<int, array<string, mixed>>  $overtime
     * @return list<array<string, mixed>>
     */
    private function punchesWithSchedule(array $rows, array $variance, array $overtime): array
    {
        return collect($rows)
            ->map(function (array $row) use ($variance, $overtime): array {
                if ($row['starts_shift'] !== true) {
                    return [...$row, 'schedule' => null, 'schedule_label' => null, 'schedule_marks' => [], 'overtime' => null];
                }

                $shift = $variance[$row['entry_id']] ?? null;

                return [
                    ...$row,
                    'schedule' => $shift?->toArray(),
                    'schedule_label' => $shift?->summary() ?? 'Unscheduled',
                    // The parts as well as the phrase: the printed report
                    // colours lateness, and should not have to read the
                    // sentence back to find it.
                    'schedule_marks' => $shift?->marks() ?? [],
                    'overtime' => $overtime[$row['entry_id']] ?? null,
                ];
            })
            ->all();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array<string, int>
     */
    private function reportTotals(Collection $rows): array
    {
        return [
            'employees' => $rows->count(),
            'days_present' => (int) $rows->sum('days_present'),
            'total_minutes' => (int) $rows->sum('total_minutes'),
            'scheduled_days' => (int) $rows->sum('scheduled_days'),
            'late_minutes' => (int) $rows->sum('late_minutes'),
            'over_break_minutes' => (int) $rows->sum('over_break_minutes'),
            'over_rest_break_minutes' => (int) $rows->sum('over_rest_break_minutes'),
            'undertime_minutes' => (int) $rows->sum('undertime_minutes'),
            'days_late' => (int) $rows->sum('days_late'),
        ];
    }
}
