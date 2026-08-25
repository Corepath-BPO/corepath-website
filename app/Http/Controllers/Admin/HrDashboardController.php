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
            // What HR chases rather than what happened: every one of these is
            // a queue somebody has to empty, and none of them prompts anyone
            // on its own.
            'attention' => $this->needsAttention(),
            'celebrations' => $this->celebrations($today),
            'upcomingHolidays' => HolidayService::upcoming(5),
            'staffOptions' => $this->staffOptions(),
            'leaveTypes' => $this->leaveTypeOptions(),
        ]);
    }

    /**
     * The queues and the gaps, as counts.
     *
     * Routes are left to the client: it already imports them, and building
     * URLs here would duplicate what Wayfinder generates.
     *
     * @return array<string, int>
     */
    private function needsAttention(): array
    {
        return [
            'pendingLeaves' => LeaveRequest::where('status', LeaveStatus::Pending->value)->count(),
            'pendingMonetizations' => LeaveMonetization::where('status', LeaveStatus::Pending->value)->count(),
            'pendingChangeRequests' => EmployeeChangeRequest::query()->pending()->count(),
            // Neither written out nor uploaded: nobody has said what this
            // person is accountable for.
            'missingJobDescription' => Employee::query()
                ->whereNull('job_description')
                ->whereNull('job_description_path')
                ->count(),
            // Asked to declare their 201 file and still have not.
            'awaitingDeclaration' => Employee::query()
                ->where('declaration_required', true)
                ->whereNull('file_submitted_at')
                ->count(),
            'notOnboarded' => Employee::query()
                ->whereHas('user', fn ($query) => $query->whereNull('onboarded_at'))
                ->count(),
        ];
    }

    /**
     * Birthdays and work anniversaries falling this month.
     *
     * The one thing on this page that is not a queue. HR is asked for it
     * constantly and there was nowhere to read it.
     *
     * @return array{birthdays: list<array<string, mixed>>, anniversaries: list<array<string, mixed>>}
     */
    private function celebrations(Carbon $today): array
    {
        $birthdays = Employee::query()
            ->with('user:id,name,photo_path')
            ->whereNotNull('birthdate')
            ->whereMonth('birthdate', $today->month)
            ->orderByRaw('DAY(birthdate)')
            ->get()
            ->map(fn (Employee $employee): array => [
                'id' => $employee->id,
                'name' => $employee->user?->name,
                'photo' => $employee->user?->photo_path,
                'day' => $employee->birthdate?->format('M j'),
                'is_today' => $employee->birthdate?->isBirthday($today) === true,
            ])
            ->all();

        $anniversaries = Employee::query()
            ->with('user:id,name,photo_path')
            ->whereNotNull('hire_date')
            ->whereMonth('hire_date', $today->month)
            ->whereYear('hire_date', '<', $today->year)
            ->orderByRaw('DAY(hire_date)')
            ->get()
            ->map(fn (Employee $employee): array => [
                'id' => $employee->id,
                'name' => $employee->user?->name,
                'photo' => $employee->user?->photo_path,
                'day' => $employee->hire_date?->format('M j'),
                'years' => (int) $employee->hire_date?->diffInYears($today),
            ])
            ->all();

        return ['birthdays' => $birthdays, 'anniversaries' => $anniversaries];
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
