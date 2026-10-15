<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RequestItemKind;
use App\Enums\RequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\RejectAssetRequestRequest;
use App\Models\AssetRequest;
use App\Support\AssetRequestApproval;
use App\Support\AssetRequestThread;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AssetRequestController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/requests/Index', [
            'requests' => AssetRequest::query()
                ->with(['employee.user:id,name,photo_path', 'employee.supervisor:id,name', 'items', 'endorsedBy:id,name', 'reviewedBy:id,name', 'comments.author:id,name'])
                ->latest('id')
                ->get()
                ->map(fn (AssetRequest $assetRequest): array => [
                    'id' => $assetRequest->id,
                    'employee_name' => $assetRequest->employee?->user?->name,
                    'employee_photo' => $assetRequest->employee?->user?->photo_path,
                    'summary' => $assetRequest->items
                        ->map(fn ($item): string => $item->kind === RequestItemKind::Asset
                            ? ($item->asset_type?->label() ?? '')
                            : ($item->account_system?->label() ?? ''))
                        ->filter()
                        ->implode(', '),
                    'note' => $assetRequest->note,
                    'submitted_at' => $assetRequest->created_at->toDateString(),
                    'status' => $assetRequest->status->value,
                    'status_label' => $assetRequest->status->label(),
                    // Inventory sees it waiting, but cannot act until the
                    // requester's supervisor has endorsed it.
                    'awaiting_supervisor' => $assetRequest->isAwaitingSupervisor(),
                    'supervisor_name' => $assetRequest->employee?->supervisor?->name,
                    'endorsed_by' => $assetRequest->endorsedBy?->name,
                    'endorsement_note' => $assetRequest->endorsement_note,
                    'can_decide' => AssetRequestApproval::inventoryCanDecide(request()->user(), $assetRequest),
                    'thread' => AssetRequestThread::entries($assetRequest),
                    'can_comment' => AssetRequestThread::canComment(request()->user(), $assetRequest),
                ])->values(),
        ]);
    }

    public function approve(AssetRequest $assetRequest): RedirectResponse
    {
        DB::transaction(function () use ($assetRequest): void {
            $request = AssetRequest::query()->with('employee')->lockForUpdate()->findOrFail($assetRequest->id);

            $this->authorizeDecision($request);

            $request->update([
                'status' => RequestStatus::Approved,
                'reviewed_by_user_id' => request()->user()->id,
                'reviewed_at' => now(),
            ]);
        });

        return to_route('admin.issuances.create', ['request' => $assetRequest->id]);
    }

    public function reject(RejectAssetRequestRequest $request, AssetRequest $assetRequest): RedirectResponse
    {
        DB::transaction(function () use ($request, $assetRequest): void {
            $assetRequest = AssetRequest::query()->with('employee')->lockForUpdate()->findOrFail($assetRequest->id);

            $this->authorizeDecision($assetRequest);

            $assetRequest->update([
                'status' => RequestStatus::Rejected,
                'reviewed_by_user_id' => $request->user()->id,
                'reviewed_at' => now(),
                'decision_reason' => $request->validated('decision_reason'),
            ]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Request rejected.')]);

        return to_route('admin.requests.index');
    }

    /**
     * Only pending requests the supervisor has already endorsed, or that have
     * no supervisor to endorse them. An admin who is the requester's own
     * supervisor endorses by deciding, and that is recorded too.
     */
    private function authorizeDecision(AssetRequest $assetRequest): void
    {
        $user = request()->user();

        abort_unless(AssetRequestApproval::inventoryCanDecide($user, $assetRequest), 403);

        if ($assetRequest->isAwaitingSupervisor()) {
            AssetRequestApproval::endorse($assetRequest, $user);
        }
    }
}
