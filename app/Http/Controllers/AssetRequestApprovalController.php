<?php

namespace App\Http\Controllers;

use App\Enums\RequestItemKind;
use App\Enums\RequestStatus;
use App\Models\AssetRequest;
use App\Models\AssetRequestItem;
use App\Support\AssetRequestApproval;
use App\Support\AssetRequestThread;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Asset requests a supervisor is asked to endorse before Inventory sees them.
 *
 * A supervisor is usually not an inventory admin and cannot reach /admin, so
 * this sits beside their other approvals. Endorsing does not issue anything:
 * it passes the request on to Inventory, who still decide what to hand out.
 */
class AssetRequestApprovalController extends Controller
{
    public function index(Request $request): Response
    {
        $supervisor = $request->user();

        // Nobody reports to them: there is no queue, and the sidebar never
        // offers the link. A stale bookmark still lands here.
        abort_unless($supervisor->supervisesAnyone(), 403);

        return Inertia::render('asset-requests/Approvals', [
            'requests' => AssetRequestApproval::queueFor($supervisor)
                ->with(['employee:id,user_id,employee_number,supervisor_id', 'employee.user:id,name,photo_path', 'items', 'endorsedBy:id,name', 'reviewedBy:id,name', 'comments.author:id,name'])
                ->orderByRaw("CASE WHEN status = 'pending' AND endorsed_at IS NULL THEN 0 ELSE 1 END")
                ->latest('id')
                ->get()
                ->map(fn (AssetRequest $assetRequest): array => [
                    'id' => $assetRequest->id,
                    'employee_name' => $assetRequest->employee?->user?->name,
                    'employee_photo' => $assetRequest->employee?->user?->photo_path,
                    'employee_number' => $assetRequest->employee?->employee_number,
                    'items' => $assetRequest->items
                        ->map(fn (AssetRequestItem $item): ?string => $item->kind === RequestItemKind::Asset
                            ? $item->asset_type?->label()
                            : $item->account_system?->label())
                        ->filter()
                        ->values(),
                    'note' => $assetRequest->note,
                    'submitted_at' => $assetRequest->created_at->toDateString(),
                    'awaiting_me' => $assetRequest->isAwaitingSupervisor(),
                    'status_label' => $this->statusLabel($assetRequest),
                    'endorsed_by' => $assetRequest->endorsedBy?->name,
                    'endorsement_note' => $assetRequest->endorsement_note,
                    'decision_reason' => $assetRequest->decision_reason,
                    'thread' => AssetRequestThread::entries($assetRequest),
                    'can_comment' => AssetRequestThread::canComment($supervisor, $assetRequest),
                ])
                ->all(),
        ]);
    }

    public function endorse(Request $request, AssetRequest $assetRequest): RedirectResponse
    {
        // Inventory decides on the strength of this, so the supervisor says
        // why the request is needed rather than just passing it along.
        $validated = $request->validate([
            'endorsement_note' => ['required', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $assetRequest, $validated): void {
            $locked = AssetRequest::query()->with('employee')->lockForUpdate()->findOrFail($assetRequest->id);

            abort_unless(AssetRequestApproval::canEndorse($request->user(), $locked), 403);

            AssetRequestApproval::endorse($locked, $request->user(), $validated['endorsement_note']);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Request endorsed to Inventory.')]);

        return to_route('asset-approvals.index');
    }

    public function reject(Request $request, AssetRequest $assetRequest): RedirectResponse
    {
        $validated = $request->validate([
            'decision_reason' => ['required', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $assetRequest, $validated): void {
            $locked = AssetRequest::query()->with('employee')->lockForUpdate()->findOrFail($assetRequest->id);

            abort_unless(AssetRequestApproval::canEndorse($request->user(), $locked), 403);

            $locked->update([
                'status' => RequestStatus::Rejected,
                'reviewed_by_user_id' => $request->user()->id,
                'reviewed_at' => now(),
                'decision_reason' => $validated['decision_reason'],
            ]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Request rejected.')]);

        return to_route('asset-approvals.index');
    }

    /**
     * Where the request stands, read from the supervisor's side.
     */
    private function statusLabel(AssetRequest $assetRequest): string
    {
        if ($assetRequest->isAwaitingSupervisor()) {
            return 'Awaiting you';
        }

        if ($assetRequest->status === RequestStatus::Pending) {
            return 'With Inventory';
        }

        return $assetRequest->status->label();
    }
}
