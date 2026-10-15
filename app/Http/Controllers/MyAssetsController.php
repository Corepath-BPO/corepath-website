<?php

namespace App\Http\Controllers;

use App\Enums\AccountSystem;
use App\Enums\AssetType;
use App\Enums\IssuanceStatus;
use App\Enums\RequestItemKind;
use App\Http\Requests\AcknowledgeIssuanceRequest;
use App\Models\Account;
use App\Models\AssetRequest;
use App\Models\AssetRequestItem;
use App\Models\Issuance;
use App\Models\IssuanceItem;
use App\Support\AssetRequestThread;
use App\Support\SignatureStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MyAssetsController extends Controller
{
    public function index(Request $request): Response
    {
        $employee = $request->user()->employee;

        $issuances = $employee === null
            ? collect()
            : $employee->issuances()
                ->with(['items.asset', 'accounts', 'issuedBy:id,name'])
                ->latest('issued_date')
                ->latest('id')
                ->get();

        $requests = $employee === null
            ? collect()
            : $employee->assetRequests()
                ->with(['items', 'employee.supervisor:id,name', 'employee.user:id,name', 'endorsedBy:id,name', 'reviewedBy:id,name', 'comments.author:id,name'])
                ->latest('id')
                ->get();

        return Inertia::render('MyAssets', [
            'issuances' => $issuances->map(fn (Issuance $issuance): array => [
                'id' => $issuance->id,
                'issued_date' => $issuance->issued_date->toDateString(),
                'status' => $issuance->status->value,
                'status_label' => $issuance->status->label(),
                'needs_acknowledgment' => $issuance->status === IssuanceStatus::Pending,
                'issued_by' => $issuance->issuedBy?->name,
                'employee_signed_at' => $issuance->employee_signed_at?->toDateString(),
                'items' => $issuance->items->map(fn (IssuanceItem $item): array => [
                    'id' => $item->id,
                    'asset_name' => $item->asset?->name,
                    'serial_number' => $item->asset?->serial_number,
                    'condition_on_issuance' => $item->condition_on_issuance?->label(),
                    'returned_at' => $item->returned_at?->toDateString(),
                ])->values(),
                'accounts' => $issuance->accounts->map(fn (Account $account): array => [
                    'id' => $account->id,
                    'system_label' => $account->system->label(),
                    'username_or_email' => $account->username_or_email,
                    'date_revoked' => $account->date_revoked?->toDateString(),
                ])->values(),
            ])->values(),
            'requests' => $requests->map(fn (AssetRequest $req): array => [
                'id' => $req->id,
                'status' => $req->status->value,
                'status_label' => $req->isAwaitingSupervisor()
                    ? 'Awaiting '.($req->employee->supervisor?->name ?? 'supervisor')
                    : $req->status->label(),
                'note' => $req->note,
                'decision_reason' => $req->decision_reason,
                'submitted_at' => $req->created_at->toDateString(),
                'can_cancel' => $req->canBeCancelled(),
                'thread' => AssetRequestThread::entries($req),
                'can_comment' => AssetRequestThread::canComment($request->user(), $req),
                'items' => $req->items->map(fn (AssetRequestItem $item): array => [
                    'label' => $item->kind === RequestItemKind::Asset
                        ? $item->asset_type?->label()
                        : $item->account_system?->label(),
                ])->values(),
            ])->values(),
            'assetTypes' => array_map(
                fn (AssetType $t): array => ['value' => $t->value, 'label' => $t->label()],
                AssetType::cases(),
            ),
            'accountSystems' => array_map(
                fn (AccountSystem $s): array => ['value' => $s->value, 'label' => $s->label()],
                AccountSystem::cases(),
            ),
        ]);
    }

    public function acknowledge(AcknowledgeIssuanceRequest $request, Issuance $issuance): RedirectResponse
    {
        abort_unless($issuance->employee_id === $request->user()->employee?->id, 403);
        abort_unless($issuance->status === IssuanceStatus::Pending, 403);

        $signaturePath = SignatureStorage::store($request->validated()['signature'], 'employee');

        abort_if($signaturePath === null, 422);

        $issuance->update([
            'employee_signature_path' => $signaturePath,
            'employee_signed_at' => now(),
            'status' => IssuanceStatus::Acknowledged,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Agreement acknowledged.'),
        ]);

        return to_route('my-assets');
    }
}
