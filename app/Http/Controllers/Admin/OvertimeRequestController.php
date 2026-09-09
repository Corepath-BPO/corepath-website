<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OvertimeStatus;
use App\Http\Controllers\Controller;
use App\Models\OvertimeRequest;
use App\Support\OvertimeApproval;
use App\Support\OvertimePayload;
use App\Support\OvertimeReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * HR's view of overtime across the company.
 *
 * Two jobs, deliberately kept apart. The override: HR can decide a request a
 * supervisor has left sitting, which is the same decision recorded the same
 * way. And payroll: approved hours are ticked off once handed over, so a
 * period can be closed without the same overtime being paid twice.
 */
class OvertimeRequestController extends Controller
{
    public function index(Request $request): Response
    {
        $from = Carbon::parse($request->date('from') ?? now()->startOfMonth())->startOfDay();
        $to = Carbon::parse($request->date('to') ?? now()->endOfMonth())->endOfDay();

        $requests = OvertimeRequest::query()
            ->whereDate('work_date', '>=', $from)
            ->whereDate('work_date', '<=', $to)
            ->with(['user:id,name', 'user.employee:id,user_id,employee_number', 'reviewer:id,name', 'payrollProcessor:id,name'])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('work_date')
            ->orderByDesc('id')
            ->get();

        return Inertia::render('admin/overtime/Index', [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'requests' => $requests
                ->map(fn (OvertimeRequest $overtime): array => OvertimePayload::rowWithAttendance($overtime))
                ->all(),
            'totals' => $this->totals($requests),
        ]);
    }

    public function approve(Request $request, OvertimeRequest $overtimeRequest): RedirectResponse
    {
        $this->authorizeDecision($request, $overtimeRequest);

        OvertimeReview::approve($overtimeRequest, $request->user(), $this->note($request));

        return $this->done(__('Overtime approved.'));
    }

    public function reject(Request $request, OvertimeRequest $overtimeRequest): RedirectResponse
    {
        $this->authorizeDecision($request, $overtimeRequest);

        OvertimeReview::reject($overtimeRequest, $request->user(), $this->note($request));

        return $this->done(__('Overtime disapproved.'));
    }

    /**
     * Tick approved hours off as handed to payroll, or take the tick back.
     *
     * The employee is not told: nothing about their request changed, and a
     * second mail saying "approved" again would only confuse.
     */
    public function process(Request $request, OvertimeRequest $overtimeRequest): RedirectResponse
    {
        abort_unless($overtimeRequest->status === OvertimeStatus::Approved, 403);

        if ($overtimeRequest->isPayrollProcessed()) {
            OvertimeReview::clearPayrollProcessed($overtimeRequest);

            return $this->done(__('Marked as not yet processed.'));
        }

        OvertimeReview::markPayrollProcessed($overtimeRequest, $request->user());

        return $this->done(__('Marked as processed for payroll.'));
    }

    /**
     * The figures HR closes a period on.
     *
     * @param  Collection<int, OvertimeRequest>  $requests
     * @return array{pending: int, approved_hours: float, awaiting_payroll_hours: float, awaiting_payroll: int}
     */
    private function totals(Collection $requests): array
    {
        $approved = $requests->where('status', OvertimeStatus::Approved);
        $awaitingPayroll = $approved->filter(
            fn (OvertimeRequest $overtime): bool => ! $overtime->isPayrollProcessed()
        );

        return [
            'pending' => $requests->where('status', OvertimeStatus::Pending)->count(),
            'approved_hours' => round((float) $approved->sum('hours'), 2),
            'awaiting_payroll' => $awaitingPayroll->count(),
            'awaiting_payroll_hours' => round((float) $awaitingPayroll->sum('hours'), 2),
        ];
    }

    private function authorizeDecision(Request $request, OvertimeRequest $overtimeRequest): void
    {
        abort_unless(OvertimeApproval::canDecide($request->user(), $overtimeRequest), 403);
    }

    private function note(Request $request): ?string
    {
        return $request->validate([
            'review_note' => ['nullable', 'string', 'max:2000'],
        ])['review_note'] ?? null;
    }

    private function done(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
