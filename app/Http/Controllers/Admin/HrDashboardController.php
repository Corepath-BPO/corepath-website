<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LeaveDayPortion;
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
                // Everyone on file, with the working headcount beside it:
                // employee rows are never deleted -- leaving is a status --
                // so this total counts everyone the company ever hired and is
                // only readable next to the active count.
                'totalStaff' => Employee::count(),
                'activeStaff' => Employee::query()->currentlyEmployed()->count(),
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
            'dayPortions' => $this->dayPortionOptions(),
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
            // Scoped on the model rather than spelled out here, because each
            // of these links to a page that filters by the same scope. A count
            // that disagrees with the list it opens is worse than no count.
            'missingJobDescription' => Employee::query()->missingJobDescription()->count(),
            'awaitingDeclaration' => Employee::query()->awaitingDeclaration()->count(),
            'notOnboarded' => Employee::query()->notOnboarded()->count(),
        ];
    }

    /**
     * Birthdays and work anniversaries falling this month.
     *
     * The one thing on this page that is not a queue. HR is asked for it
     * constantly and there was nowhere to read it.
     *
     * Current staff only. This list is acted on -- a greeting is posted, a
     * cake is bought -- and someone who left in March should not be wished a
     * happy anniversary in July.
     *
     * @return array{birthdays: list<array<string, mixed>>, anniversaries: list<array<string, mixed>>}
     */
    private function celebrations(Carbon $today): array
    {
        $birthdays = Employee::query()
            ->currentlyEmployed()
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
            ->currentlyEmployed()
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
     * Who HR can file a leave request on behalf of.
     *
     * Staff who have left are left out: nothing can be filed for them, and
     * the picker is long enough without the whole employment history in it.
     *
     * @return list<array{id: int, name: string}>
     */
    private function staffOptions(): array
    {
        return User::query()
            ->where(function ($query): void {
                $query->whereHas('employee', fn ($employee) => $employee->currentlyEmployed())
                    ->orWhere('is_admin', true);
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

    /**
     * @return list<array{value: string, label: string, day_value: float}>
     */
    private function dayPortionOptions(): array
    {
        return array_map(
            fn (LeaveDayPortion $portion): array => [
                'value' => $portion->value,
                'label' => $portion->label(),
                'day_value' => $portion->dayValue(),
            ],
            LeaveDayPortion::cases(),
        );
    }
}
