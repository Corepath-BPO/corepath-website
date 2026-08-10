<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LeaveCreditType;
use App\Enums\LeaveStatus;
use App\Http\Controllers\Controller;
use App\Models\LeaveMonetization;
use App\Notifications\LeaveMonetizationReviewed;
use App\Support\LeaveLedger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LeaveMonetizationController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/leaves/Monetizations', [
            'requests' => LeaveMonetization::query()
                ->with(['user:id,name', 'user.employee:id,user_id,employee_number,leave_balance', 'reviewer:id,name'])
                ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
                ->orderByDesc('created_at')
                ->get()
                ->map(fn (LeaveMonetization $request): array => $this->present($request)),
        ]);
    }

    public function approve(Request $request, LeaveMonetization $leaveMonetization): RedirectResponse
    {
        abort_unless($leaveMonetization->status === LeaveStatus::Pending, 403);

        $validated = $request->validate([
            'review_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $employee = $leaveMonetization->user->employee;
        $before = $employee?->leave_balance;

        $leaveMonetization->update([
            'status' => LeaveStatus::Approved,
            'review_note' => $validated['review_note'] ?? null,
            'leave_balance_before' => $before,
            'leave_balance_after' => $before,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        if ($employee !== null) {
            LeaveLedger::post(
                $employee,
                LeaveCreditType::Monetization,
                -(float) $leaveMonetization->days,
                note: __('Cash-out of :days days', ['days' => (float) $leaveMonetization->days]),
                source: $leaveMonetization,
                recordedBy: $request->user()->id,
            );

            $leaveMonetization->update(['leave_balance_after' => $employee->refresh()->leave_balance]);
        }

        $leaveMonetization->user->notify(new LeaveMonetizationReviewed($leaveMonetization));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Cash-out request approved.'),
        ]);

        return to_route('admin.leave-monetizations.index');
    }

    public function reject(Request $request, LeaveMonetization $leaveMonetization): RedirectResponse
    {
        abort_unless($leaveMonetization->status === LeaveStatus::Pending, 403);

        $validated = $request->validate([
            'review_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $leaveMonetization->update([
            'status' => LeaveStatus::Rejected,
            'review_note' => $validated['review_note'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        $leaveMonetization->user->notify(new LeaveMonetizationReviewed($leaveMonetization));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Cash-out request disapproved.'),
        ]);

        return to_route('admin.leave-monetizations.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function present(LeaveMonetization $request): array
    {
        return [
            'id' => $request->id,
            'employee_name' => $request->user->name,
            'employee_number' => $request->user->employee?->employee_number,
            'employee_leave_balance' => $request->user->employee?->leave_balance,
            'days' => (float) $request->days,
            'reason' => $request->reason,
            'status' => $request->status->value,
            'status_label' => $request->status->label(),
            'review_note' => $request->review_note,
            'reviewer_name' => $request->reviewer?->name,
            'reviewed_at' => $request->reviewed_at?->toDayDateTimeString(),
            'leave_balance_before' => $request->leave_balance_before,
            'leave_balance_after' => $request->leave_balance_after,
            'filed_at' => $request->created_at?->toDateString(),
        ];
    }
}
