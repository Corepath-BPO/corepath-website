<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Enums\AssetType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAssetRequest;
use App\Http\Requests\UpdateAssetRequest;
use App\Models\Asset;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class AssetController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/assets/Index', [
            'assets' => Asset::query()
                ->with(['issuanceItems' => function ($query): void {
                    $query->whereNull('returned_at')->with('issuance.employee.user:id,name');
                }])
                ->orderBy('name')
                ->orderByDesc('id')
                ->get()
                ->map(fn (Asset $asset): array => [
                    'id' => $asset->id,
                    'asset_tag' => $asset->asset_tag,
                    'type' => $asset->type->value,
                    'type_label' => $asset->type->label(),
                    'name' => $asset->name,
                    'brand_model' => $asset->brand_model,
                    'serial_number' => $asset->serial_number,
                    'condition' => $asset->condition->value,
                    'condition_label' => $asset->condition->label(),
                    'status' => $asset->status->value,
                    'status_label' => $asset->status->label(),
                    'notes' => $asset->notes,
                    'current_holder' => $asset->issuanceItems->first()?->issuance?->employee?->user?->name,
                ]),
            'assetTypes' => $this->options(AssetType::cases()),
            'conditions' => $this->options(AssetCondition::cases()),
            'statuses' => $this->options(AssetStatus::cases()),
        ]);
    }

    public function store(StoreAssetRequest $request): RedirectResponse
    {
        Asset::create($request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Asset created.'),
        ]);

        return to_route('admin.assets.index');
    }

    public function update(UpdateAssetRequest $request, Asset $asset): RedirectResponse
    {
        $asset->update($request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Asset updated.'),
        ]);

        return to_route('admin.assets.index');
    }

    public function destroy(Asset $asset): RedirectResponse
    {
        if ($asset->issuanceItems()->exists()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('This asset has issuance history and cannot be deleted. Retire it instead.'),
            ]);

            return to_route('admin.assets.index');
        }

        $asset->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Asset deleted.'),
        ]);

        return to_route('admin.assets.index');
    }

    /**
     * @param  array<int, AssetType|AssetCondition|AssetStatus>  $cases
     * @return list<array{value: string, label: string}>
     */
    private function options(array $cases): array
    {
        return array_map(fn ($case): array => [
            'value' => $case->value,
            'label' => $case->label(),
        ], $cases);
    }
}
