<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AssetStatus;
use App\Enums\IssuanceStatus;
use App\Enums\RequestItemKind;
use App\Enums\RequestStatus;
use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Asset;
use App\Models\AssetRequest;
use App\Models\Issuance;
use Inertia\Inertia;
use Inertia\Response;

class InventoryDashboardController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('admin/dashboards/Inventory', [
            'inventory' => [
                'totalAssets' => Asset::count(),
                'availableAssets' => Asset::where('status', AssetStatus::Available->value)->count(),
                'assignedAssets' => Asset::where('status', AssetStatus::Assigned->value)->count(),
                'retiredAssets' => Asset::where('status', AssetStatus::Retired->value)->count(),
                'activeAccounts' => Account::active()->count(),
                'totalIssuances' => Issuance::count(),
                'pendingSignatures' => Issuance::where('status', IssuanceStatus::Pending->value)->count(),
                'pendingRequests' => AssetRequest::where('status', RequestStatus::Pending->value)->count(),
            ],
            'assetsByType' => $this->assetsByType(),
            'pendingRequests' => $this->pendingRequests(),
            'awaitingSignature' => $this->awaitingSignature(),
        ]);
    }

    /**
     * Asset counts grouped by type, largest first.
     *
     * @return list<array{type: string, label: string, total: int, available: int}>
     */
    private function assetsByType(): array
    {
        return Asset::query()
            ->selectRaw('type, COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as available', [AssetStatus::Available->value])
            ->groupBy('type')
            ->orderByDesc('total')
            ->get()
            ->map(fn (Asset $asset): array => [
                'type' => $asset->type->value,
                'label' => $asset->type->label(),
                'total' => (int) $asset->total,
                'available' => (int) $asset->available,
            ])
            ->all();
    }

    /**
     * Asset requests still awaiting an approve/reject decision.
     *
     * @return list<array{id: int, employee_name: ?string, summary: string, submitted_at: string}>
     */
    private function pendingRequests(): array
    {
        return AssetRequest::query()
            ->with(['employee.user:id,name', 'items'])
            ->where('status', RequestStatus::Pending->value)
            ->latest('id')
            ->limit(6)
            ->get()
            ->map(fn (AssetRequest $assetRequest): array => [
                'id' => $assetRequest->id,
                'employee_name' => $assetRequest->employee?->user?->name,
                'summary' => $assetRequest->items
                    ->map(fn ($item): string => $item->kind === RequestItemKind::Asset
                        ? ($item->asset_type?->label() ?? '')
                        : ($item->account_system?->label() ?? ''))
                    ->filter()
                    ->implode(', '),
                'submitted_at' => $assetRequest->created_at->toDateString(),
            ])
            ->all();
    }

    /**
     * Issuances handed out but not yet acknowledged by the employee.
     *
     * @return list<array{id: int, employee_name: ?string, issued_date: string, items: int}>
     */
    private function awaitingSignature(): array
    {
        return Issuance::query()
            ->with('employee.user:id,name')
            ->withCount('items')
            ->where('status', IssuanceStatus::Pending->value)
            ->orderBy('issued_date')
            ->limit(6)
            ->get()
            ->map(fn (Issuance $issuance): array => [
                'id' => $issuance->id,
                'employee_name' => $issuance->employee?->user?->name,
                'issued_date' => $issuance->issued_date->toDateString(),
                'items' => $issuance->items_count,
            ])
            ->all();
    }
}
