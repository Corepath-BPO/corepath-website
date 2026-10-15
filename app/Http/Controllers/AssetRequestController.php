<?php

namespace App\Http\Controllers;

use App\Enums\RequestStatus;
use App\Http\Requests\StoreAssetRequestRequest;
use App\Models\AssetRequest;
use App\Notifications\AssetRequestSubmitted;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class AssetRequestController extends Controller
{
    public function store(StoreAssetRequestRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $employee = $request->user()->employee;
        $employeeId = $employee->id;

        $assetRequest = DB::transaction(function () use ($data, $employeeId): AssetRequest {
            $assetRequest = AssetRequest::create([
                'employee_id' => $employeeId,
                'status' => RequestStatus::Pending,
                'note' => $data['note'] ?? null,
            ]);

            foreach ($data['items'] as $item) {
                $assetRequest->items()->create([
                    'kind' => $item['kind'],
                    'asset_type' => $item['asset_type'] ?? null,
                    'account_system' => $item['account_system'] ?? null,
                    'note' => $item['note'] ?? null,
                ]);
            }

            return $assetRequest;
        });

        // The supervisor endorses before Inventory sees it; with nobody named,
        // it is already in Inventory's queue and there is no one to tag.
        $employee->supervisor?->notify(new AssetRequestSubmitted($assetRequest));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $employee->supervisor_id !== null
                ? __('Request sent to your supervisor for endorsement.')
                : __('Request submitted.'),
        ]);

        return to_route('my-assets');
    }

    public function cancel(AssetRequest $assetRequest): RedirectResponse
    {
        abort_unless($assetRequest->employee_id === request()->user()->employee?->id, 403);
        abort_unless($assetRequest->status === RequestStatus::Pending, 403);

        $assetRequest->update(['status' => RequestStatus::Cancelled]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Request cancelled.'),
        ]);

        return to_route('my-assets');
    }
}
