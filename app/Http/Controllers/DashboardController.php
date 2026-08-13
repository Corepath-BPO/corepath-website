<?php

namespace App\Http\Controllers;

use App\Enums\LeaveStatus;
use App\Models\Award;
use App\Models\LeaveRequest;
use App\Models\TimeEntry;
use App\Support\AnnouncementFeed;
use App\Support\HolidayService;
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
            // The current honoree. Recognition belongs where staff already
            // look, not only on a page a visitor might find.
            'honoree' => $this->honoree(),
            'upcomingHolidays' => HolidayService::upcoming(5),
        ]);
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
