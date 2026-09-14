<?php

namespace App\Http\Controllers;

use App\Enums\LeaveStatus;
use App\Models\Award;
use App\Models\LeaveRequest;
use App\Models\TimeEntry;
use App\Models\User;
use App\Support\AnnouncementFeed;
use App\Support\HolidayService;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The personal ("my work") dashboard, shown to staff and admins alike.
 *
 * Each admin module has its own dashboard — see App\Http\Controllers\Admin.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $today = Carbon::today();

        // The shift in progress, not the day's row -- see MyTimeController.
        $entry = TimeEntry::openShiftFor($user) ?? new TimeEntry([
            'user_id' => $user->id,
            'work_date' => $today,
        ]);

        return Inertia::render('staff/Dashboard', [
            'today' => [
                'status' => $entry->status(),
                'clock_in_at' => $entry->clock_in_at?->format('g:i A'),
                'meal_break_start_at' => $entry->meal_break_start_at?->format('g:i A'),
                'meal_break_end_at' => $entry->meal_break_end_at?->format('g:i A'),
                'clock_out_at' => $entry->clock_out_at?->format('g:i A'),
                'worked_minutes' => $entry->worked_minutes,
            ],
            'leaveSummary' => [
                'pending' => $user->leaveRequests()->where('status', LeaveStatus::Pending->value)->count(),
                'approvedUpcoming' => $user->leaveRequests()
                    ->where('status', LeaveStatus::Approved->value)
                    ->whereDate('end_date', '>=', $today)
                    ->count(),
            ],
            'recentLeaves' => $user->leaveRequests()
                ->orderByDesc('created_at')
                ->limit(5)
                ->get()
                ->map(fn (LeaveRequest $leave): array => [
                    'id' => $leave->id,
                    'leave_type_label' => $leave->leave_type->label(),
                    'start_date' => $leave->start_date->toDateString(),
                    'end_date' => $leave->end_date->toDateString(),
                    'days' => $leave->days,
                    'status' => $leave->status->value,
                    'status_label' => $leave->status->label(),
                ]),
            'recentAttendance' => $user->timeEntries()
                ->orderByDesc('work_date')
                ->orderByDesc('clock_in_at')
                ->limit(7)
                ->get()
                ->map(fn (TimeEntry $entry): array => [
                    'work_date' => $entry->work_date->toDateString(),
                    'clock_in_at' => $entry->clock_in_at?->format('g:i A'),
                    'clock_out_at' => $entry->clock_out_at?->format('g:i A'),
                    'worked_minutes' => $entry->worked_minutes,
                ]),
            'announcements' => AnnouncementFeed::latest($user),
            // Theirs alone: the greeting is read off their own record, on
            // their own dashboard.
            'celebration' => $this->celebration($user, $today),
            // The current honoree. Recognition belongs where staff already
            // look, not only on a page a visitor might find.
            'honoree' => $this->honoree(),
            'upcomingHolidays' => HolidayService::upcoming(5),
        ]);
    }

    /**
     * The signed-in person's own birthday or work anniversary, if today is one.
     *
     * Private on purpose. HR's dashboard lists the month's celebrations for
     * the people who plan them; this greets the one person it is about, on
     * the page only they can see, so nobody is announced to the company
     * without having asked to be.
     *
     * Both can fall on the same day -- somebody hired on their birthday --
     * so the two are reported side by side rather than one winning.
     *
     * Somebody who has left is not greeted: their account can outlive their
     * employment, and a work anniversary they are not working for reads as
     * the system not knowing they are gone.
     *
     * @return array{birthday: bool, anniversaryYears: int|null}|null
     */
    private function celebration(User $user, Carbon $today): ?array
    {
        $employee = $user->employee;

        if ($employee === null || $employee->employment_status->hasLeft()) {
            return null;
        }

        $birthday = $employee->birthdate !== null
            && $this->fallsToday($employee->birthdate, $today);

        $anniversaryYears = null;

        if ($employee->hire_date !== null && $this->fallsToday($employee->hire_date, $today)) {
            $years = (int) $employee->hire_date->diffInYears($today);

            // The hire date itself is a first day, not an anniversary.
            $anniversaryYears = $years >= 1 ? $years : null;
        }

        if (! $birthday && $anniversaryYears === null) {
            return null;
        }

        return [
            'birthday' => $birthday,
            'anniversaryYears' => $anniversaryYears,
        ];
    }

    /**
     * Whether a past date's month and day land on today.
     *
     * 29 February exists one year in four, and the alternative to greeting
     * those staff on the 28th is never greeting them at all.
     */
    private function fallsToday(CarbonInterface $date, Carbon $today): bool
    {
        if ($date->month === $today->month && $date->day === $today->day) {
            return true;
        }

        return $date->month === 2 && $date->day === 29
            && $today->month === 2 && $today->day === 28
            && ! $today->isLeapYear();
    }

    /**
     * The most recent award, or null before there is one.
     *
     * Not filtered by is_published: that switch decides what visitors see, not
     * what colleagues do. An award kept off the public site is still the
     * company recognising someone, and this is where staff read it.
     *
     * @return array{name: string, role: ?string, title: string, period: string, citation: ?string, photo: ?string, is_public: bool}|null
     */
    private function honoree(): ?array
    {
        $award = Award::query()
            ->with('employee.user:id,name,photo_path')
            ->inWallOrder()
            ->first();

        return $award === null ? null : [
            'name' => $award->recipient_name,
            'role' => $award->recipient_title,
            'title' => $award->title(),
            'period' => $award->periodLabel(),
            'citation' => $award->citation,
            'photo' => $award->photo(),
            // Lets the card offer the public page only when there is one.
            'is_public' => $award->is_published,
        ];
    }
}
