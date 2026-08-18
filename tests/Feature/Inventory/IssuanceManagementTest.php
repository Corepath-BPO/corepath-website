<?php

use App\Enums\AccountSystem;
use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Enums\IssuanceStatus;
use App\Enums\RequestStatus;
use App\Models\Account;
use App\Models\Asset;
use App\Models\AssetRequest;
use App\Models\Employee;
use App\Models\Issuance;
use App\Models\IssuanceItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('admin can view the issuances index', function () {
    $admin = User::factory()->admin()->create();
    Issuance::factory()->count(2)->create();

    $this->actingAs($admin)
        ->get(route('admin.issuances.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/issuances/Index')
            ->has('issuances', 2),
        );
});

test('admin can open the create form with available assets and employees', function () {
    $admin = User::factory()->admin()->create();
    Employee::factory()->count(2)->create();
    Asset::factory()->count(3)->create();
    Asset::factory()->assigned()->create();

    $this->actingAs($admin)
        ->get(route('admin.issuances.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/issuances/Create')
            ->has('employees', 2)
            ->has('availableAssets', 3),
        );
});

test('creating an issuance assigns the selected assets and grants accounts', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create();
    $assetA = Asset::factory()->create(['condition' => AssetCondition::Good]);
    $assetB = Asset::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.issuances.store'), [
            'employee_id' => $employee->id,
            'issued_date' => '2026-07-17',
            'asset_ids' => [$assetA->id, $assetB->id],
            'accounts' => [
                ['system' => AccountSystem::CompanyEmail->value, 'username_or_email' => 'jane@corepath.test'],
            ],
            'finalize' => true,
        ])
        ->assertRedirect();

    $issuance = Issuance::firstWhere('employee_id', $employee->id);
    expect($issuance)->not->toBeNull()
        ->and($issuance->status)->toBe(IssuanceStatus::Pending)
        ->and($issuance->issued_by_user_id)->toBe($admin->id)
        ->and($issuance->items)->toHaveCount(2)
        ->and($issuance->accounts)->toHaveCount(1);

    expect($assetA->fresh()->status)->toBe(AssetStatus::Assigned)
        ->and($assetB->fresh()->status)->toBe(AssetStatus::Assigned);

    $item = $issuance->items->firstWhere('asset_id', $assetA->id);
    expect($item->condition_on_issuance)->toBe(AssetCondition::Good);

    expect(Account::where('issuance_id', $issuance->id)->first()->date_granted->toDateString())
        ->toBe('2026-07-17');
});

test('creating an issuance rejects assets that are already assigned', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create();
    $assigned = Asset::factory()->assigned()->create();

    $this->actingAs($admin)
        ->post(route('admin.issuances.store'), [
            'employee_id' => $employee->id,
            'issued_date' => '2026-07-17',
            'asset_ids' => [$assigned->id],
        ])
        ->assertSessionHasErrors('asset_ids.0');
});

test('an issuance saved as draft stays a draft', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create();
    $asset = Asset::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.issuances.store'), [
            'employee_id' => $employee->id,
            'issued_date' => '2026-07-17',
            'asset_ids' => [$asset->id],
            'finalize' => false,
        ]);

    expect(Issuance::firstWhere('employee_id', $employee->id)->status)
        ->toBe(IssuanceStatus::Draft);
});

test('admin can view an issuance', function () {
    $admin = User::factory()->admin()->create();
    $issuance = Issuance::factory()->create();
    IssuanceItem::factory()->create(['issuance_id' => $issuance->id]);

    $this->actingAs($admin)
        ->get(route('admin.issuances.show', $issuance))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/issuances/Show')
            ->where('issuance.id', $issuance->id)
            ->has('issuance.items', 1),
        );
});

test('returning an item frees the asset and completes the issuance when all are returned', function () {
    $admin = User::factory()->admin()->create();
    $asset = Asset::factory()->assigned()->create();
    $issuance = Issuance::factory()->create();
    $item = IssuanceItem::factory()->create([
        'issuance_id' => $issuance->id,
        'asset_id' => $asset->id,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.issuances.items.return', [$issuance, $item]), [
            'returned_at' => '2026-07-17',
            'condition_on_return' => AssetCondition::Fair->value,
        ])
        ->assertRedirect();

    expect($item->fresh()->returned_at)->not->toBeNull()
        ->and($item->fresh()->condition_on_return)->toBe(AssetCondition::Fair)
        ->and($asset->fresh()->status)->toBe(AssetStatus::Available)
        ->and($issuance->fresh()->status)->toBe(IssuanceStatus::Returned);
});

test('admin can download the agreement pdf', function () {
    $admin = User::factory()->admin()->create();
    $issuance = Issuance::factory()->create();
    IssuanceItem::factory()->create(['issuance_id' => $issuance->id]);

    $response = $this->actingAs($admin)
        ->get(route('admin.issuances.agreement', $issuance));

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('application/pdf');
});

test('staff cannot access issuances', function () {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)
        ->get(route('admin.issuances.index'))
        ->assertForbidden();
});

test('deleting an issuance frees its assets, drops its accounts, and reopens the request', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create();
    $asset = Asset::factory()->assigned()->create();
    $issuance = Issuance::factory()->create(['employee_id' => $employee->id]);
    IssuanceItem::factory()->create([
        'issuance_id' => $issuance->id,
        'asset_id' => $asset->id,
    ]);
    $account = Account::factory()->create([
        'employee_id' => $employee->id,
        'issuance_id' => $issuance->id,
    ]);
    $assetRequest = AssetRequest::factory()->create([
        'employee_id' => $employee->id,
        'status' => RequestStatus::Fulfilled,
        'issuance_id' => $issuance->id,
    ]);

    $this->actingAs($admin)
        ->delete(route('admin.issuances.destroy', $issuance))
        ->assertRedirect(route('admin.issuances.index'));

    expect(Issuance::find($issuance->id))->toBeNull()
        ->and(IssuanceItem::where('issuance_id', $issuance->id)->exists())->toBeFalse()
        ->and(Account::find($account->id))->toBeNull()
        ->and($asset->fresh()->status)->toBe(AssetStatus::Available);

    $assetRequest->refresh();
    expect($assetRequest->status)->toBe(RequestStatus::Approved)
        ->and($assetRequest->issuance_id)->toBeNull();
});

test('deleting an issuance leaves an already returned asset alone', function () {
    $admin = User::factory()->admin()->create();
    $asset = Asset::factory()->create(['status' => AssetStatus::Retired]);
    $issuance = Issuance::factory()->draft()->create();
    IssuanceItem::factory()->returned()->create([
        'issuance_id' => $issuance->id,
        'asset_id' => $asset->id,
    ]);

    $this->actingAs($admin)
        ->delete(route('admin.issuances.destroy', $issuance))
        ->assertRedirect(route('admin.issuances.index'));

    expect($asset->fresh()->status)->toBe(AssetStatus::Retired);
});

test('an acknowledged issuance can be deleted and its signatures are removed', function () {
    Storage::fake('local');
    Storage::disk('local')->put('signatures/employee-test.png', 'png');
    Storage::disk('local')->put('signatures/issuer-test.png', 'png');

    $admin = User::factory()->admin()->create();
    $issuance = Issuance::factory()->acknowledged()->create([
        'employee_signature_path' => 'signatures/employee-test.png',
        'issuer_signature_path' => 'signatures/issuer-test.png',
    ]);

    $this->actingAs($admin)
        ->delete(route('admin.issuances.destroy', $issuance))
        ->assertRedirect(route('admin.issuances.index'));

    expect(Issuance::find($issuance->id))->toBeNull();
    Storage::disk('local')->assertMissing('signatures/employee-test.png');
    Storage::disk('local')->assertMissing('signatures/issuer-test.png');
});

test('staff cannot delete an issuance', function () {
    $staff = User::factory()->staff()->create();
    $issuance = Issuance::factory()->create();

    $this->actingAs($staff)
        ->delete(route('admin.issuances.destroy', $issuance))
        ->assertForbidden();

    expect(Issuance::find($issuance->id))->not->toBeNull();
});
