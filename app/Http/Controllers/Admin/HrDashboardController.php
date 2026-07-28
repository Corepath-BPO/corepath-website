<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EmploymentStatus;
use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeChangeRequest;
use App\Models\LeaveMonetization;
use App\Models\LeaveRequest;
use App\Models\Position;
use App\Models\TimeEntry;
use App\Models\User;
use App\Support\AnnouncementFeed;
use App\Support\HolidayService;
use App\Support\HrAnalytics;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class HrDashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $today = Carbon::today();
        $departmentId = $request->integer('department') ?: null;

        return Inertia::render('admin/dashboards/Hr', [
            'analytics' => HrAnalytics::for($departmentId),
            'departmentOptions' => Department::query()
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (Department $department): array => [
                    'value' => (string) $department->id,
                    'label' => $department->name,
                ])
                ->all(),
            'hr' => [
                'totalStaff' => Employee::count(),
                'activeStaff' => Employee::where('employment_status', EmploymentStatus::Active->value)->count(),
                // Counts people, not shifts -- someone called back in for
                // overtime has two rows today and is still one person present.
                'presentToday' => TimeEntry::whereDate('work_date', $today)
                    ->whereNotNull('clock_in_at')
                    ->distinct('user_id')
                    ->count('user_id'),
                'onLeaveToday' => LeaveRequest::where('status', LeaveStatus::Approved->value)
                    ->whereDate('start_date', '<=', $today)
                    ->whereDate('end_date', '>=', $today)
                    ->distinct('user_id')
                    ->count('user_id'),
                'pendingLeaves' => LeaveRequest::where('status', LeaveStatus::Pending->value)->count(),
                'pendingMonetizations' => LeaveMonetization::where('status', LeaveStatus::Pending->value)->count(),
                // Change requests have no other prompt: nobody is notified
                // when staff raise one, so without a count on the dashboard
                // they sit in the queue unseen.
                'pendingChangeRequests' => EmployeeChangeRequest::query()->pending()->count(),
                'departments' => Department::count(),
                'positions' => Position::count(),
            ],
            'pendingLeaveRequests' => LeaveRequest::query()
                ->with('user:id,name')
                ->where('status', LeaveStatus::Pending->value)
                ->orderByDesc('created_at')
                ->limit(6)
                ->get()
                ->map(fn (LeaveRequest $leave): array => [
                    'id' => $leave->id,
                    'employee_name' => $leave->user->name,
                    'leave_type_label' => $leave->leave_type->label(),
                    'start_date' => $leave->start_date->toDateString(),
                    'end_date' => $leave->end_date->toDateString(),
                    'days' => $leave->days,
                ]),
            'pendingMonetizations' => LeaveMonetization::query()
                ->with('user:id,name')
                ->where('status', LeaveStatus::Pending->value)
                ->orderByDesc('created_at')
                ->limit(6)
                ->get()
                ->map(fn (LeaveMonetization $monetization): array => [
                    'id' => $monetization->id,
                    'employee_name' => $monetization->user->name,
                    'days' => (float) $monetization->days,
                ]),
            'upcomingLeaves' => LeaveRequest::query()
                ->with('user:id,name')
                ->where('status', LeaveStatus::Approved->value)
                ->whereDate('end_date', '>=', $today)
                ->orderBy('start_date')
                ->limit(6)
                ->get()
                ->map(fn (LeaveRequest $leave): array => [
                    'id' => $leave->id,
                    'employee_name' => $leave->user->name,
                    'leave_type_label' => $leave->leave_type->label(),
                    'start_date' => $leave->start_date->toDateString(),
                    'end_date' => $leave->end_date->toDateString(),
                    'days' => $leave->days,
                ]),
            'calendar' => $this->miniCalendar($today),
            'announcements' => AnnouncementFeed::latest(),
            'upcomingHolidays' => HolidayService::upcoming(5),
            'staffOptions' => $this->staffOptions(),
            'leaveTypes' => $this->leaveTypeOptions(),
        ]);
    }

    /**
     * Approved + pending leave events for the current month, for the mini calendar.
     *
     * @return array{month: string, monthLabel: string, events: list<array{start_date: string, end_date: string, status: string}>, holidayDates: list<string>}
     */
    private function miniCalendar(Carbon $today): array
    {
        $monthStart = $today->copy()->startOfMonth();
        $monthEnd = $today->copy()->endOfMonth();

        $events = LeaveRequest::query()
            ->whereIn('status', [LeaveStatus::Approved->value, LeaveStatus::Pending->value])
            ->whereDate('start_date', '<=', $monthEnd)
            ->whereDate('end_date', '>=', $monthStart)
            ->get()
            ->map(fn (LeaveRequest $leave): array => [
                'start_date' => $leave->start_date->toDateString(),
                'end_date' => $leave->end_date->toDateString(),
                'status' => $leave->status->value,
            ])
            ->all();

        $holidayDates = array_values(array_unique(array_map(
            fn (array $holiday): string => $holiday['date'],
            HolidayService::forMonth($monthStart),
        )));

        return [
            'month' => $monthStart->toDateString(),
            'monthLabel' => $monthStart->format('F Y'),
            'events' => $events,
            'holidayDates' => $holidayDates,
        ];
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    private function staffOptions(): array
    {
        return User::query()
            ->where(function ($query): void {
                $query->whereHas('employee')->orWhere('is_admin', true);
            })
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (User $user): array => ['id' => $user->id, 'name' => $user->name])
            ->all();
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function leaveTypeOptions(): array
    {
        return array_map(
            fn (LeaveType $type): array => ['value' => $type->value, 'label' => $type->label()],
            LeaveType::cases(),
        );
    }
}
