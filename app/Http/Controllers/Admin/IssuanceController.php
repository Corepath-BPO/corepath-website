<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccountSystem;
use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Enums\IssuanceStatus;
use App\Enums\RequestItemKind;
use App\Enums\RequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReturnIssuanceItemRequest;
use App\Http\Requests\StoreIssuanceRequest;
use App\Models\Account;
use App\Models\Asset;
use App\Models\AssetRequest;
use App\Models\Employee;
use App\Models\Issuance;
use App\Models\IssuanceItem;
use App\Support\SignatureStorage;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class IssuanceController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/issuances/Index', [
            'issuances' => Issuance::query()
                ->with(['employee.user:id,name'])
                ->withCount('items')
                ->latest('issued_date')
                ->latest('id')
                ->get()
                ->map(fn (Issuance $issuance): array => [
                    'id' => $issuance->id,
                    'employee_name' => $issuance->employee?->user?->name,
                    'issued_date' => $issuance->issued_date->toDateString(),
                    'status' => $issuance->status->value,
                    'status_label' => $issuance->status->label(),
                    'items_count' => $issuance->items_count,
                ]),
        ]);
    }

    public function create(Request $request): Response
    {
        $assetRequest = AssetRequest::query()
            ->with('items')
            ->whereKey($request->integer('request'))
            ->where('status', RequestStatus::Approved)
            ->first();

        return Inertia::render('admin/issuances/Create', [
            'employees' => $this->employeeOptions(),
            'availableAssets' => Asset::available()
                ->orderBy('name')
                ->get()
                ->map(fn (Asset $asset): array => [
                    'id' => $asset->id,
                    'name' => $asset->name,
                    'type_label' => $asset->type->label(),
                    'asset_tag' => $asset->asset_tag,
                    'serial_number' => $asset->serial_number,
                    'condition_label' => $asset->condition->label(),
                ]),
            'accountSystems' => $this->options(AccountSystem::cases()),
            'fromRequest' => $assetRequest === null ? null : [
                'id' => $assetRequest->id,
                'employee_id' => $assetRequest->employee_id,
                'hints' => $assetRequest->items
                    ->map(fn ($item): string => $item->kind === RequestItemKind::Asset
                        ? ($item->asset_type?->label() ?? '')
                        : ($item->account_system?->label() ?? ''))
                    ->filter()
                    ->values()
                    ->all(),
            ],
        ]);
    }

    public function store(StoreIssuanceRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $finalize = (bool) ($data['finalize'] ?? false);

        $signaturePath = SignatureStorage::store($data['issuer_signature'] ?? null, 'issuer');

        DB::transaction(function () use ($data, $finalize, $signaturePath, $request): void {
            $assetRequest = null;

            if (isset($data['request_id'])) {
                $assetRequest = AssetRequest::query()
                    ->lockForUpdate()
                    ->findOrFail($data['request_id']);

                abort_unless($assetRequest->status === RequestStatus::Approved, 422);
                abort_unless($assetRequest->employee_id === $data['employee_id'], 422);
            }

            $issuance = Issuance::create([
                'employee_id' => $data['employee_id'],
                'issued_date' => $data['issued_date'],
                'supervisor_id' => $data['supervisor_id'] ?? null,
                'issued_by_user_id' => $request->user()->id,
                'status' => $finalize ? IssuanceStatus::Pending : IssuanceStatus::Draft,
                'issuer_signature_path' => $signaturePath,
                'issuer_signed_at' => $signaturePath !== null ? now() : null,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($data['asset_ids'] ?? [] as $assetId) {
                $asset = Asset::findOrFail($assetId);

                IssuanceItem::create([
                    'issuance_id' => $issuance->id,
                    'asset_id' => $asset->id,
                    'condition_on_issuance' => $asset->condition,
                ]);

                $asset->update(['status' => AssetStatus::Assigned]);
            }

            foreach ($data['accounts'] ?? [] as $account) {
                Account::create([
                    'employee_id' => $data['employee_id'],
                    'issuance_id' => $issuance->id,
                    'system' => $account['system'],
                    'label' => $account['label'] ?? null,
                    'username_or_email' => $account['username_or_email'],
                    'date_granted' => $data['issued_date'],
                ]);
            }

            if ($assetRequest !== null) {
                $assetRequest->update([
                    'status' => RequestStatus::Fulfilled,
                    'issuance_id' => $issuance->id,
                ]);
            }
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Issuance created.'),
        ]);

        return to_route('admin.issuances.index');
    }

    public function show(Issuance $issuance): Response
    {
        $issuance->load([
            'employee.user:id,name,email',
            'employee.position:id,title',
            'employee.department:id,name',
            'supervisor.user:id,name',
            'issuedBy:id,name',
            'items.asset',
            'accounts',
        ]);

        return Inertia::render('admin/issuances/Show', [
            'issuance' => [
                'id' => $issuance->id,
                'employee_name' => $issuance->employee?->user?->name,
                'position' => $issuance->employee?->position?->title,
                'department' => $issuance->employee?->department?->name,
                'supervisor_name' => $issuance->supervisor?->user?->name,
                'issued_by' => $issuance->issuedBy?->name,
                'issued_date' => $issuance->issued_date->toDateString(),
                'status' => $issuance->status->value,
                'status_label' => $issuance->status->label(),
                'notes' => $issuance->notes,
                'employee_signed_at' => $issuance->employee_signed_at?->toDateTimeString(),
                'issuer_signed_at' => $issuance->issuer_signed_at?->toDateTimeString(),
                'items' => $issuance->items->map(fn (IssuanceItem $item): array => [
                    'id' => $item->id,
                    'asset_name' => $item->asset?->name,
                    'asset_tag' => $item->asset?->asset_tag,
                    'serial_number' => $item->asset?->serial_number,
                    'condition_on_issuance' => $item->condition_on_issuance?->label(),
                    'returned_at' => $item->returned_at?->toDateString(),
                    'condition_on_return' => $item->condition_on_return?->label(),
                    'return_notes' => $item->return_notes,
                ])->values(),
                'accounts' => $issuance->accounts->map(fn (Account $account): array => [
                    'id' => $account->id,
                    'system_label' => $account->system->label(),
                    'label' => $account->label,
                    'username_or_email' => $account->username_or_email,
                    'date_granted' => $account->date_granted->toDateString(),
                    'date_revoked' => $account->date_revoked?->toDateString(),
                ])->values(),
            ],
            'conditions' => $this->options(AssetCondition::cases()),
        ]);
    }

    public function returnItem(ReturnIssuanceItemRequest $request, Issuance $issuance, IssuanceItem $item): RedirectResponse
    {
        abort_unless($item->issuance_id === $issuance->id, 404);

        $data = $request->validated();

        DB::transaction(function () use ($issuance, $item, $data): void {
            $item->update([
                'returned_at' => $data['returned_at'],
                'condition_on_return' => $data['condition_on_return'],
                'return_notes' => $data['return_notes'] ?? null,
            ]);

            $item->asset?->update(['status' => AssetStatus::Available]);

            $allReturned = $issuance->items()->whereNull('returned_at')->doesntExist();

            if ($allReturned && $issuance->items()->exists()) {
                $issuance->update(['status' => IssuanceStatus::Returned]);
            }
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Item marked as returned.'),
        ]);

        return to_route('admin.issuances.show', $issuance);
    }

    /**
     * Delete an issuance at any status. An acknowledged agreement is a signed
     * record, so the page confirms that before the request reaches here.
     */
    public function destroy(Issuance $issuance): RedirectResponse
    {
        DB::transaction(function () use ($issuance): void {
            $issuance->load('items.asset');

            foreach ($issuance->items as $item) {
                if ($item->returned_at === null && $item->asset?->status === AssetStatus::Assigned) {
                    $item->asset->update(['status' => AssetStatus::Available]);
                }
            }

            $issuance->accounts()->delete();

            AssetRequest::query()
                ->where('issuance_id', $issuance->id)
                ->update([
                    'status' => RequestStatus::Approved,
                    'issuance_id' => null,
                ]);

            $this->deleteSignature($issuance->issuer_signature_path);
            $this->deleteSignature($issuance->employee_signature_path);

            $issuance->items()->delete();
            $issuance->delete();
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Issuance deleted.'),
        ]);

        return to_route('admin.issuances.index');
    }

    public function agreement(Issuance $issuance): HttpResponse
    {
        $issuance->load([
            'employee.user:id,name,email',
            'employee.position:id,title',
            'employee.department:id,name',
            'supervisor.user:id,name',
            'issuedBy:id,name',
            'items.asset',
            'accounts',
        ]);

        $pdf = Pdf::loadView('reports/issuance-agreement', [
            'issuance' => $issuance,
            'logo' => $this->brandLogo(),
            'employeeSignature' => $this->signatureDataUri($issuance->employee_signature_path),
            'issuerSignature' => $this->signatureDataUri($issuance->issuer_signature_path),
        ])->setPaper('a4');

        return $pdf->stream('Agreement-'.Str::slug($issuance->employee?->user?->name ?? 'issuance').'-'.$issuance->id.'.pdf');
    }

    private function brandLogo(): ?string
    {
        $path = public_path('logo.png');

        return is_file($path) ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($path)) : null;
    }

    private function signatureDataUri(?string $path): ?string
    {
        if ($path === null || ! Storage::disk('local')->exists($path)) {
            return null;
        }

        return 'data:image/png;base64,'.base64_encode((string) Storage::disk('local')->get($path));
    }

    private function deleteSignature(?string $path): void
    {
        if ($path !== null && Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
        }
    }

    /**
     * @return Collection<int, array{id: int, name: string}>
     */
    private function employeeOptions()
    {
        return Employee::query()
            ->with('user:id,name')
            ->get()
            ->map(fn (Employee $employee): array => [
                'id' => $employee->id,
                'name' => $employee->user?->name ?? 'Employee #'.$employee->id,
            ])
            ->sortBy('name')
            ->values();
    }

    /**
     * @param  array<int, AccountSystem|AssetCondition>  $cases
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
