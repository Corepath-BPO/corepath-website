<?php

namespace App\Http\Controllers;

use App\Enums\OvertimeStatus;
use App\Http\Requests\StoreOvertimeRequest;
use App\Models\OvertimeRequest;
use App\Notifications\OvertimeRequestSubmitted;
use App\Support\OvertimeApproval;
use App\Support\OvertimePayload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\Response;

/**
 * An employee's own overtime requests.
 *
 * Overtime can be filed ahead of the hours or after them: authorisation asked
 * for in advance and a claim raised against a shift already worked are the
 * same record, and the approver sees the punches either way.
 */
class OvertimeRequestController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('overtime/Index', [
            'requests' => OvertimeRequest::query()
                ->where('user_id', $request->user()->id)
                ->with(['user:id,name', 'reviewer:id,name', 'payrollProcessor:id,name'])
                ->orderByDesc('work_date')
                ->orderByDesc('id')
                ->get()
                ->map(fn (OvertimeRequest $overtime): array => OvertimePayload::row($overtime))
                ->all(),
        ]);
    }

    public function store(StoreOvertimeRequest $request): RedirectResponse
    {
        ['started_at' => $startedAt, 'ended_at' => $endedAt] = $request->window();

        $overtime = OvertimeRequest::query()->create([
            'user_id' => $request->user()->id,
            'work_date' => $startedAt->toDateString(),
            'started_at' => $startedAt,
            'ended_at' => $endedAt,
            'hours' => round($startedAt->diffInMinutes($endedAt) / 60, 2),
            'reason' => $request->validated('reason'),
            'status' => OvertimeStatus::Pending,
        ]);

        Notification::send(
            OvertimeApproval::recipients($overtime),
            new OvertimeRequestSubmitted($overtime),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Overtime request submitted for approval.'),
        ]);

        return to_route('overtime.index');
    }

    public function destroy(Request $request, OvertimeRequest $overtimeRequest): RedirectResponse
    {
        abort_unless($overtimeRequest->user_id === $request->user()->id, 403);
        abort_unless($overtimeRequest->canBeWithdrawn(), 403);

        $overtimeRequest->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Overtime request withdrawn.'),
        ]);

        return to_route('overtime.index');
    }
}
