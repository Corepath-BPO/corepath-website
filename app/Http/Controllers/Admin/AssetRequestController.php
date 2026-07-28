<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RequestItemKind;
use App\Enums\RequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\RejectAssetRequestRequest;
use App\Models\AssetRequest;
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
                ->with(['employee.user:id,name,photo_path', 'items'])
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
                ])->values(),
        ]);
    }

    public function approve(AssetRequest $assetRequest): RedirectResponse
    {
        DB::transaction(function () use ($assetRequest): void {
            $request = AssetRequest::query()->lockForUpdate()->findOrFail($assetRequest->id);

            abort_unless($request->status === RequestStatus::Pending, 403);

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
            $assetRequest = AssetRequest::query()->lockForUpdate()->findOrFail($assetRequest->id);

            abort_unless($assetRequest->status === RequestStatus::Pending, 403);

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
}
