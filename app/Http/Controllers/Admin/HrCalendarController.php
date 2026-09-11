<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LeaveStatus;
use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Support\HolidayService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The whole workforce's leave, month by month, plus what is coming up and what
 * has already been taken.
 *
 * Distinct from the personal calendar at /my/calendar: that one narrows to the
 * signed-in user unless they are an admin, and lives in the personal
 * workspace. HR needs the same view as a module page, and needs the history
 * and upcoming lists a single month grid cannot show.
 */
class HrCalendarController extends Controller
{
    public function __invoke(Request $request): Response
    {
        // Immutable throughout: Illuminate\Support\Carbon mutates in place, so
        // deriving the range and the prev/next links off one instance would
        // have each call move the same object and hand back the wrong month.
        $rangeStart = $this->resolveMonth($request->query('month'));
        $rangeEnd = $rangeStart->endOfMonth();
        $today = Carbon::today();

        $events = LeaveRequest::query()
            ->with('user:id,name')
            // Leaves that overlap the visible month, not merely start in it:
            // a leave running across the month boundary belongs to both.
            ->where('start_date', '<=', $rangeEnd->toDateString())
            ->where('end_date', '>=', $rangeStart->toDateString())
            ->orderBy('start_date')
            ->get()
            ->map(fn (LeaveRequest $leave): array => $this->present($leave))
            ->all();

        return Inertia::render('admin/hr/Calendar', [
            'month' => $rangeStart->toDateString(),
            'monthLabel' => $rangeStart->format('F Y'),
            'prevMonth' => $rangeStart->subMonth()->format('Y-m'),
            'nextMonth' => $rangeStart->addMonth()->format('Y-m'),
            'events' => $events,
            // HolidayService takes the mutable Carbon; converted here rather
            // than widening a service the rest of the app already calls.
            'holidays' => HolidayService::forMonth(Carbon::instance($rangeStart)),
            'upcoming' => $this->upcoming($today),
            'history' => $this->history($today),
        ]);
    }

    /**
     * Approved leave that has not finished yet, soonest first.
     *
     * @return list<array<string, mixed>>
     */
    private function upcoming(Carbon $today): array
    {
        return LeaveRequest::query()
            ->with('user:id,name')
            ->where('status', LeaveStatus::Approved->value)
            ->whereDate('end_date', '>=', $today)
            ->orderBy('start_date')
            ->limit(50)
            ->get()
            ->map(fn (LeaveRequest $leave): array => $this->present($leave))
            ->all();
    }

    /**
     * Leave already finished, most recent first.
     *
     * Every outcome, not only approved: the record of what was turned down is
     * part of the history HR is looking for.
     *
     * @return list<array<string, mixed>>
     */
    private function history(Carbon $today): array
    {
        return LeaveRequest::query()
            ->with('user:id,name')
            ->whereDate('end_date', '<', $today)
            ->orderByDesc('end_date')
            ->limit(50)
            ->get()
            ->map(fn (LeaveRequest $leave): array => $this->present($leave))
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function present(LeaveRequest $leave): array
    {
        return [
            'id' => $leave->id,
            'employee_name' => $leave->user->name,
            'leave_type_label' => $leave->leave_type->label(),
            'start_date' => $leave->start_date->toDateString(),
            'end_date' => $leave->end_date->toDateString(),
            'day_portion_label' => $leave->day_portion->label(),
            'days' => $leave->days,
            'status' => $leave->status->value,
            'status_label' => $leave->status->label(),
        ];
    }

    private function resolveMonth(?string $month): CarbonImmutable
    {
        try {
            return $month !== null
                ? CarbonImmutable::createFromFormat('Y-m', $month)->startOfMonth()
                : CarbonImmutable::today()->startOfMonth();
        } catch (\Throwable) {
            return CarbonImmutable::today()->startOfMonth();
        }
    }
}
