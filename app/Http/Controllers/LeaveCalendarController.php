<?php

namespace App\Http\Controllers;

use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Models\LeaveRequest;
use App\Support\HolidayService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class LeaveCalendarController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $month = $this->resolveMonth($request->query('month'));
        $rangeStart = $month->copy()->startOfMonth();
        $rangeEnd = $month->copy()->endOfMonth();

        $events = LeaveRequest::query()
            ->with('user:id,name')
            // Leaves that overlap the visible month.
            ->where('start_date', '<=', $rangeEnd->toDateString())
            ->where('end_date', '>=', $rangeStart->toDateString())
            ->when(! $user->isAdmin(), function ($query) use ($user): void {
                // Staff see everyone's approved leaves plus all of their own.
                $query->where(function ($q) use ($user): void {
                    $q->where('status', LeaveStatus::Approved)
                        ->orWhere('user_id', $user->id);
                });
            })
            ->orderBy('start_date')
            ->get()
            ->map(fn (LeaveRequest $leave): array => [
                'id' => $leave->id,
                'employee_name' => $leave->user->name,
                'leave_type_label' => $leave->leave_type->label(),
                'start_date' => $leave->start_date->toDateString(),
                'end_date' => $leave->end_date->toDateString(),
                'status' => $leave->status->value,
                'status_label' => $leave->status->label(),
                'is_own' => $leave->user_id === $user->id,
            ]);

        return Inertia::render('LeaveCalendar', [
            'month' => $rangeStart->toDateString(),
            'monthLabel' => $rangeStart->format('F Y'),
            'prevMonth' => $rangeStart->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $rangeStart->copy()->addMonth()->format('Y-m'),
            'events' => $events,
            'holidays' => HolidayService::forMonth($rangeStart),
            'leaveTypes' => array_map(
                fn (LeaveType $type): array => ['value' => $type->value, 'label' => $type->label()],
                LeaveType::cases(),
            ),
            'leaveBalance' => $user->employee?->leave_balance,
        ]);
    }

    private function resolveMonth(?string $month): Carbon
    {
        try {
            return $month !== null ? Carbon::createFromFormat('Y-m', $month)->startOfMonth() : Carbon::today()->startOfMonth();
        } catch (\Throwable) {
            return Carbon::today()->startOfMonth();
        }
    }
}
