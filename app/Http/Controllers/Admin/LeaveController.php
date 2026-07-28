<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LeavePayStatus;
use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Http\Controllers\Controller;
use App\Http\Requests\AdminStoreLeaveRequest;
use App\Http\Requests\ApproveLeaveRequest;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Notifications\LeaveRequestSubmitted;
use App\Notifications\LeaveReviewed;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\Response;

class LeaveController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/leaves/Index', [
            'leaveRequests' => LeaveRequest::query()
                ->with(['user:id,name,photo_path', 'user.employee:id,user_id,employee_number,leave_balance', 'reviewer:id,name'])
                ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
                ->orderByDesc('created_at')
                ->get()
                ->map(fn (LeaveRequest $leave): array => $this->present($leave)),
            'staffOptions' => $this->staffOptions(),
            'leaveTypes' => $this->leaveTypeOptions(),
        ]);
    }

    /**
     * Staff members (and the current admin) who a leave can be filed for.
     *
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

    /**
     * File a leave application on behalf of the admin themselves or another staff member.
     */
    public function store(AdminStoreLeaveRequest $request): RedirectResponse
    {
        $start = Carbon::parse($request->validated('start_date'));
        $end = Carbon::parse($request->validated('end_date'));

        $leave = LeaveRequest::create([
            'user_id' => $request->validated('user_id'),
            'leave_type' => $request->validated('leave_type'),
            'leave_type_other' => $request->validated('leave_type_other'),
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'days' => (int) $start->diffInDays($end) + 1,
            'reason' => $request->validated('reason'),
            'work_covered_by' => $request->validated('work_covered_by'),
            'status' => LeaveStatus::Pending,
        ]);

        Notification::send(
            User::where('is_admin', true)->get(),
            new LeaveRequestSubmitted($leave),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Leave application filed.'),
        ]);

        return to_route('admin.leave-requests.index');
    }

    public function approve(ApproveLeaveRequest $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        $payStatus = LeavePayStatus::from($request->validated('pay_status'));
        $employee = $leaveRequest->user->employee;

        // Paid leave draws down the employee's leave balance; unpaid leave does not.
        $deducts = $payStatus === LeavePayStatus::WithPay && $employee !== null;
        $balanceBefore = $employee?->leave_balance;
        $balanceAfter = $deducts
            ? max(0, round($balanceBefore - $leaveRequest->days, 1))
            : $balanceBefore;

        $leaveRequest->update([
            'status' => LeaveStatus::Approved,
            'pay_status' => $payStatus,
            'review_note' => $request->validated('review_note'),
            'leave_balance_before' => $balanceBefore,
            'leave_balance_after' => $balanceAfter,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        if ($deducts) {
            $employee->update(['leave_balance' => $balanceAfter]);
        }

        $leaveRequest->user->notify(new LeaveReviewed($leaveRequest));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Leave request approved.'),
        ]);

        return to_route('admin.leave-requests.index');
    }

    public function reject(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        $validated = $request->validate([
            'review_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $leaveRequest->update([
            'status' => LeaveStatus::Rejected,
            'pay_status' => null,
            'review_note' => $validated['review_note'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        $leaveRequest->user->notify(new LeaveReviewed($leaveRequest));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Leave request disapproved.'),
        ]);

        return to_route('admin.leave-requests.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function present(LeaveRequest $leave): array
    {
        return [
            'id' => $leave->id,
            'employee_name' => $leave->user->name,
            'employee_photo' => $leave->user->photo_path,
            'employee_number' => $leave->user->employee?->employee_number,
            'employee_leave_balance' => $leave->user->employee?->leave_balance,
            'leave_type' => $leave->leave_type->value,
            'leave_type_label' => $leave->leave_type->label(),
            'leave_type_other' => $leave->leave_type_other,
            'start_date' => $leave->start_date->toDateString(),
            'end_date' => $leave->end_date->toDateString(),
            'days' => $leave->days,
            'reason' => $leave->reason,
            'work_covered_by' => $leave->work_covered_by,
            'status' => $leave->status->value,
            'status_label' => $leave->status->label(),
            'pay_status' => $leave->pay_status?->value,
            'pay_status_label' => $leave->pay_status?->label(),
            'review_note' => $leave->review_note,
            'reviewer_name' => $leave->reviewer?->name,
            'reviewed_at' => $leave->reviewed_at?->toDayDateTimeString(),
            'leave_balance_before' => $leave->leave_balance_before,
            'leave_balance_after' => $leave->leave_balance_after,
            'filed_at' => $leave->created_at?->toDateString(),
        ];
    }
}
