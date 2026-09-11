<?php

namespace App\Http\Controllers;

use App\Enums\LeaveDayPortion;
use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Http\Requests\StoreLeaveRequest;
use App\Models\LeaveMonetization;
use App\Models\LeaveRequest;
use App\Notifications\LeaveRequestSubmitted;
use App\Support\LeaveAccrual;
use App\Support\LeaveApproval;
use App\Support\LeaveCreditPayload;
use App\Support\LeaveDuration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\Response;

class LeaveRequestController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('leaves/Index', [
            'leaveRequests' => $request->user()->leaveRequests()
                ->with('reviewer:id,name')
                ->orderByDesc('created_at')
                ->get()
                ->map(fn (LeaveRequest $leave): array => [
                    'id' => $leave->id,
                    'leave_type' => $leave->leave_type->value,
                    'leave_type_label' => $leave->leave_type->label(),
                    'leave_type_other' => $leave->leave_type_other,
                    'start_date' => $leave->start_date->toDateString(),
                    'end_date' => $leave->end_date->toDateString(),
                    'day_portion' => $leave->day_portion->value,
                    'day_portion_label' => $leave->day_portion->label(),
                    'days' => $leave->days,
                    'charged_days' => $leave->charged_days,
                    'reason' => $leave->reason,
                    'work_covered_by' => $leave->work_covered_by,
                    'status' => $leave->status->value,
                    'status_label' => $leave->status->label(),
                    'pay_status_label' => $leave->pay_status?->label(),
                    'review_note' => $leave->review_note,
                    'reviewer_name' => $leave->reviewer?->name,
                    'reviewed_at' => $leave->reviewed_at?->toDayDateTimeString(),
                    'filed_at' => $leave->created_at?->toDateString(),
                ]),
            'leaveTypes' => $this->leaveTypeOptions(),
            'dayPortions' => $this->dayPortionOptions(),
            'leaveBalance' => (float) ($request->user()->employee?->leave_balance ?? 0),
            'leaveCredits' => LeaveCreditPayload::forEmployee($request->user()->employee),
            'leavePolicy' => [
                'annual_entitlement' => (float) config('leave.annual_entitlement', 10),
                'monthly_rate' => LeaveAccrual::monthlyRate(),
                'accrued_ytd' => LeaveAccrual::accruedThisYear($request->user()->employee),
                'next_accrual_on' => LeaveAccrual::nextAccrualDate()->toFormattedDateString(),
            ],
            'monetizations' => $request->user()->leaveMonetizations()
                ->with('reviewer:id,name')
                ->orderByDesc('created_at')
                ->get()
                ->map(fn (LeaveMonetization $m): array => [
                    'id' => $m->id,
                    'days' => (float) $m->days,
                    'reason' => $m->reason,
                    'status' => $m->status->value,
                    'status_label' => $m->status->label(),
                    'review_note' => $m->review_note,
                    'reviewer_name' => $m->reviewer?->name,
                    'reviewed_at' => $m->reviewed_at?->toDayDateTimeString(),
                    'leave_balance_after' => $m->leave_balance_after,
                    'filed_at' => $m->created_at?->toDateString(),
                ]),
        ]);
    }

    public function store(StoreLeaveRequest $request): RedirectResponse
    {
        $start = Carbon::parse($request->validated('start_date'));
        $end = Carbon::parse($request->validated('end_date'));

        $portion = LeaveDayPortion::from($request->validated('day_portion'));

        $leave = $request->user()->leaveRequests()->create([
            'leave_type' => $request->validated('leave_type'),
            'leave_type_other' => $request->validated('leave_type_other'),
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'day_portion' => $portion,
            'days' => LeaveDuration::days($start, $end, $portion),
            'reason' => $request->validated('reason'),
            'work_covered_by' => $request->validated('work_covered_by'),
            'status' => LeaveStatus::Pending,
        ]);

        $this->notifyApprovers($leave);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Leave application submitted for approval.'),
        ]);

        return to_route('leaves.index');
    }

    public function destroy(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        abort_unless($leaveRequest->user_id === $request->user()->id, 403);
        abort_unless($leaveRequest->status === LeaveStatus::Pending, 403);

        $leaveRequest->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Leave application withdrawn.'),
        ]);

        return to_route('leaves.index');
    }

    /**
     * Tell whoever decides this application, and copy HR.
     *
     * Which is the supervisor named on the employee record, or the admins when
     * there is none -- staff placed with a client have no supervisor inside
     * CorePath.
     */
    private function notifyApprovers(LeaveRequest $leave): void
    {
        Notification::send(LeaveApproval::recipients($leave), new LeaveRequestSubmitted($leave));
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
