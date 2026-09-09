<?php

namespace App\Http\Controllers;

use App\Models\OvertimeRequest;
use App\Support\OvertimeApproval;
use App\Support\OvertimePayload;
use App\Support\OvertimeReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Overtime a supervisor has been asked to decide.
 *
 * A supervisor is usually not an HR admin and cannot reach /admin, so this
 * sits beside their own time and leave. HR keeps the full queue and the
 * override; this is the same decision made from the other side.
 */
class OvertimeApprovalController extends Controller
{
    public function index(Request $request): Response
    {
        $supervisor = $request->user();

        // Nobody reports to them: there is no queue, and the sidebar never
        // offers the link. A stale bookmark still lands here.
        abort_unless($supervisor->supervisesAnyone(), 403);

        return Inertia::render('overtime/Approvals', [
            'requests' => OvertimeApproval::queueFor($supervisor)
                ->with(['user:id,name', 'user.employee:id,user_id,employee_number', 'reviewer:id,name', 'payrollProcessor:id,name'])
                ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
                ->orderByDesc('work_date')
                ->orderByDesc('id')
                ->get()
                ->map(fn (OvertimeRequest $overtime): array => OvertimePayload::rowWithAttendance($overtime))
                ->all(),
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
     * Only this employee's own supervisor decides from this screen.
     *
     * Deliberately narrower than OvertimeApproval::canDecide(), which also
     * lets HR through: an HR admin acting on someone else's report does it
     * from the admin queue, where the whole period is in front of them.
     */
    private function authorizeDecision(Request $request, OvertimeRequest $overtimeRequest): void
    {
        abort_unless(OvertimeApproval::isSupervisorOf($request->user(), $overtimeRequest), 403);
        abort_unless($overtimeRequest->status->isOpen(), 403);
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

        return to_route('overtime-approvals.index');
    }
}
