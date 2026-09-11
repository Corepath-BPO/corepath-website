<?php

namespace App\Http\Controllers;

use App\Enums\LeavePayStatus;
use App\Enums\LeaveStatus;
use App\Http\Requests\ApproveLeaveRequest;
use App\Models\LeaveRequest;
use App\Support\LeaveApproval;
use App\Support\LeaveReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Leave applications a supervisor has been asked to decide.
 *
 * A supervisor is usually not an HR admin and cannot reach /admin, so they get
 * their own screen showing nothing but their own reports' applications. HR
 * keeps the full queue and the override; this is the same decision, made from
 * the other side.
 */
class LeaveApprovalController extends Controller
{
    public function index(Request $request): Response
    {
        $supervisor = $request->user();

        // Nobody reports to them: there is no queue to show, and the sidebar
        // never offers the link. A stale bookmark still lands here.
        abort_unless($supervisor->supervisesAnyone(), 403);

        return Inertia::render('leaves/Approvals', [
            'leaveRequests' => LeaveApproval::queueFor($supervisor)
                ->with(['user:id,name,photo_path', 'user.employee:id,user_id,employee_number,leave_balance', 'reviewer:id,name'])
                ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
                ->orderByDesc('created_at')
                ->get()
                ->map(fn (LeaveRequest $leave): array => [
                    'id' => $leave->id,
                    'employee_name' => $leave->user->name,
                    'employee_photo' => $leave->user->photo_path,
                    'employee_number' => $leave->user->employee?->employee_number,
                    'employee_leave_balance' => $leave->user->employee?->leave_balance,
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
        ]);
    }

    public function approve(ApproveLeaveRequest $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        $this->authorizeDecision($request, $leaveRequest);

        LeaveReview::approve(
            $leaveRequest,
            $request->user(),
            LeavePayStatus::from($request->validated('pay_status')),
            $request->validated('review_note'),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Leave request approved.')]);

        return to_route('leave-approvals.index');
    }

    public function reject(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        $this->authorizeDecision($request, $leaveRequest);

        $validated = $request->validate([
            'review_note' => ['nullable', 'string', 'max:2000'],
        ]);

        LeaveReview::reject($leaveRequest, $request->user(), $validated['review_note'] ?? null);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Leave request disapproved.')]);

        return to_route('leave-approvals.index');
    }

    /**
     * Only this employee's own supervisor decides from this screen.
     *
     * Deliberately narrower than LeaveApproval::canDecide(), which also lets
     * HR through: an HR admin acting on someone else's report does it from the
     * admin queue, where the whole picture is in front of them -- and where
     * the days charged can be changed, which is HR's call and not this one's.
     * ApproveLeaveRequest::chargedDays() drops the field for a non-admin, so
     * approving from here always charges the days as filed.
     *
     * Already-decided applications are refused for the same reason as the
     * admin queue -- approving twice draws the balance down twice.
     */
    private function authorizeDecision(Request $request, LeaveRequest $leaveRequest): void
    {
        abort_unless(LeaveApproval::isSupervisorOf($request->user(), $leaveRequest), 403);
        abort_unless($leaveRequest->status === LeaveStatus::Pending, 403);
    }
}
