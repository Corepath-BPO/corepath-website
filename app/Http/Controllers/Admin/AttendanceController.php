<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TimeEntry;
use App\Support\PunchSummary;
use Barryvdh\DomPDF\Facade\Pdf;
use DateTimeInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceController extends Controller
{
    public function index(Request $request): Response
    {
        $date = $request->date('date');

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

        $open = $onFirstPage
            ? TimeEntry::query()
                ->with(['user:id,name', 'user.employee:id,user_id,employee_number'])
                ->when($date, fn ($query) => $query->whereDate('work_date', $date))
                ->whereNotNull('clock_in_at')
                ->whereNull('clock_out_at')
                ->orderByDesc('work_date')
                ->orderByDesc('id')
                ->get()
                ->map(fn (TimeEntry $entry): array => $this->row($entry))
                ->all()
            : [];

        $entries = TimeEntry::query()
            ->with(['user:id,name', 'user.employee:id,user_id,employee_number'])
            ->when($date, fn ($query) => $query->whereDate('work_date', $date))
            // Settled shifts only; the open ones are pinned above.
            ->whereNotNull('clock_out_at')
            // Newest first. Sorting used to happen in PHP with employee name as
            // the second key, which pushed a late punch below an earlier one
            // just because the name sorted lower.
            //
            // The tiebreaker is id rather than clock_in_at: a row is created at
            // punch-in, so a higher id is always the later shift, and unlike
            // clock_in_at it is never null -- which a cursor cannot page past.
            ->orderByDesc('work_date')
            ->orderByDesc('id')
            ->cursorPaginate(50)
            ->withQueryString()
            ->through(fn (TimeEntry $entry): array => $this->row($entry));

        return Inertia::render('admin/attendance/Index', [
            'date' => $date?->toDateString() ?? '',
            'open' => $open,
            'entries' => $entries->items(),
            // Cursor rather than page numbers: attendance only grows, and an
            // offset page 40 has to count past every row before it. A cursor
            // also cannot skip or repeat a row when new punches land mid-browse.
            'cursors' => [
                'next' => $entries->nextPageUrl(),
                'prev' => $entries->previousPageUrl(),
            ],
        ]);
    }

    /**
     * One attendance row as the table renders it.
     *
     * @return array<string, mixed>
     */
    private function row(TimeEntry $entry): array
    {
        return [
            'id' => $entry->id,
            'employee_name' => $entry->user->name,
            'employee_number' => $entry->user->employee?->employee_number,
            'work_date' => $entry->work_date->toDateString(),
            'end_date' => $entry->endDate(),
            'clock_in_at' => $entry->clock_in_at?->format('g:i A'),
            'meal_break_start_at' => $entry->meal_break_start_at?->format('g:i A'),
            'meal_break_end_at' => $entry->meal_break_end_at?->format('g:i A'),
            'clock_out_at' => $entry->clock_out_at?->format('g:i A'),
            'worked_minutes' => $entry->worked_minutes ?? $entry->calculateWorkedMinutes(),
            'status' => $entry->status(),
            // 24-hour values for the edit form.
            'clock_in_time' => $entry->clock_in_at?->format('H:i'),
            'meal_break_start_time' => $entry->meal_break_start_at?->format('H:i'),
            'meal_break_end_time' => $entry->meal_break_end_at?->format('H:i'),
            'clock_out_time' => $entry->clock_out_at?->format('H:i'),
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
                'rest_breaks' => 0,
                'punch_integrity' => $entry->punchIntegrity(),
                'geo_integrity' => null,
                'punches' => $entry->punches(),
            ],
        ];
    }

    public function update(Request $request, TimeEntry $timeEntry): RedirectResponse
    {
        $validated = $request->validate([
            'clock_in' => ['nullable', 'date_format:H:i'],
            'meal_break_start' => ['nullable', 'date_format:H:i'],
            'meal_break_end' => ['nullable', 'date_format:H:i'],
            'clock_out' => ['nullable', 'date_format:H:i'],
        ]);

        [
            $timeEntry->clock_in_at,
            $timeEntry->meal_break_start_at,
            $timeEntry->meal_break_end_at,
            $timeEntry->clock_out_at,
        ] = self::sequence($timeEntry->work_date, [
            $validated['clock_in'] ?? null,
            $validated['meal_break_start'] ?? null,
            $validated['meal_break_end'] ?? null,
            $validated['clock_out'] ?? null,
        ]);

        $timeEntry->worked_minutes = $timeEntry->clock_out_at !== null
            ? $timeEntry->calculateWorkedMinutes()
            : null;
        $timeEntry->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Attendance updated.')]);

        return back();
    }

    /**
     * Turn the edit form's times into timestamps, rolling past midnight.
     *
     * The form collects H:i with no date, which cannot express a punch-out on
     * the following morning. Pinning every punch to the shift's work_date put
     * a 10 PM -> 6 AM shift's punch-out fifteen hours before its punch-in and
     * zeroed the hours.
     *
     * Punches only ever move forward within a shift, so a time earlier than
     * the one before it belongs to the next day. Each punch is therefore
     * placed relative to its predecessor rather than to the date alone.
     *
     * @param  array<int, string|null>  $times  in, break start, break end, out
     * @return array<int, Carbon|null>
     */
    private static function sequence(DateTimeInterface $workDate, array $times): array
    {
        $date = Carbon::instance($workDate)->toDateString();
        $previous = null;

        return array_map(function (?string $time) use ($date, &$previous): ?Carbon {
            if ($time === null || $time === '') {
                return null;
            }

            $at = Carbon::parse($date.' '.$time);

            // Only ever a single day's roll: a punch cannot be more than 24
            // hours after the one before it and still belong to the shift.
            if ($previous !== null && $at->lessThan($previous)) {
                $at = $at->addDay();
            }

            return $previous = $at;
        }, $times);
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
        return TimeEntry::query()
            ->with(['user:id,name', 'user.employee:id,user_id,employee_number'])
            ->whereDate('work_date', '>=', $from)
            ->whereDate('work_date', '<=', $to)
            ->get()
            ->groupBy('user_id')
            ->map(function (Collection $entries): array {
                $user = $entries->first()->user;
                $worked = (int) $entries->sum(fn (TimeEntry $e): int => $e->worked_minutes ?? $e->calculateWorkedMinutes());
                // Distinct dates rather than rows. A day worked twice is still
                // one day present, and counting rows would also drag the
                // per-day average down to a per-shift average.
                $daysPresent = $entries
                    ->filter(fn (TimeEntry $e): bool => $e->clock_in_at !== null)
                    ->map(fn (TimeEntry $e): string => $e->work_date->toDateString())
                    ->unique()
                    ->count();

                $punches = PunchSummary::forEntries($entries);

                return [
                    'employee_name' => $user->name,
                    'employee_number' => $user->employee?->employee_number,
                    'days_present' => $daysPresent,
                    'total_minutes' => $worked,
                    'avg_minutes' => $daysPresent > 0 ? (int) round($worked / $daysPresent) : 0,
                    // Expanded on demand in the UI, so the summary reads as a
                    // summary until someone asks for the punches behind it.
                    'punches' => $punches['rows'],
                    'punch_totals' => $punches['totals'],
                ];
            })
            ->sortBy('employee_name')
            ->values();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array{employees: int, days_present: int, total_minutes: int}
     */
    private function reportTotals(Collection $rows): array
    {
        return [
            'employees' => $rows->count(),
            'days_present' => (int) $rows->sum('days_present'),
            'total_minutes' => (int) $rows->sum('total_minutes'),
        ];
    }
}
