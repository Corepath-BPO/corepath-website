<?php

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Enums\AssetType;
use App\Models\Asset;
use App\Models\Employee;
use App\Models\Issuance;
use App\Models\IssuanceItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('admin can view the assets index', function () {
    $admin = User::factory()->admin()->create();
    Asset::factory()->count(3)->create();

    $this->actingAs($admin)
        ->get(route('admin.assets.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/assets/Index')
            ->has('assets', 3),
        );
});

test('the index surfaces the current holder of an assigned asset', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create();
    $asset = Asset::factory()->assigned()->create();
    $issuance = Issuance::factory()->create(['employee_id' => $employee->id]);
    IssuanceItem::factory()->create([
        'issuance_id' => $issuance->id,
        'asset_id' => $asset->id,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.assets.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('assets.0.current_holder', $employee->user->name),
        );
});

test('admin can create, update and delete an asset', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.assets.store'), [
            'asset_tag' => 'CP-12345',
            'type' => AssetType::Laptop->value,
            'name' => 'Dell Latitude',
            'brand_model' => 'Latitude 5540',
            'serial_number' => 'SN-1',
            'condition' => AssetCondition::New->value,
            'status' => AssetStatus::Available->value,
        ])
        ->assertRedirect(route('admin.assets.index'));

    $asset = Asset::firstWhere('asset_tag', 'CP-12345');
    expect($asset)->not->toBeNull()
        ->and($asset->type)->toBe(AssetType::Laptop);

    $this->actingAs($admin)
        ->put(route('admin.assets.update', $asset), [
            'type' => AssetType::Laptop->value,
            'name' => 'Dell Latitude',
            'condition' => AssetCondition::Good->value,
            'status' => AssetStatus::Retired->value,
        ])
        ->assertRedirect(route('admin.assets.index'));

    expect($asset->fresh()->status)->toBe(AssetStatus::Retired)
        ->and($asset->fresh()->condition)->toBe(AssetCondition::Good);

    $this->actingAs($admin)
        ->delete(route('admin.assets.destroy', $asset))
        ->assertRedirect(route('admin.assets.index'));

    expect(Asset::find($asset->id))->toBeNull();
});

test('an asset with issuance history cannot be deleted', function () {
    $admin = User::factory()->admin()->create();
    $asset = Asset::factory()->assigned()->create();
    IssuanceItem::factory()->create(['asset_id' => $asset->id]);

    $this->actingAs($admin)
        ->delete(route('admin.assets.destroy', $asset))
        ->assertRedirect(route('admin.assets.index'));

    expect(Asset::find($asset->id))->not->toBeNull();
});

test('asset tag must be unique when present', function () {
    $admin = User::factory()->admin()->create();
    Asset::factory()->create(['asset_tag' => 'CP-DUP']);

    $this->actingAs($admin)
        ->post(route('admin.assets.store'), [
            'asset_tag' => 'CP-DUP',
            'type' => AssetType::Mouse->value,
            'name' => 'Mouse',
            'condition' => AssetCondition::Good->value,
            'status' => AssetStatus::Available->value,
        ])
        ->assertSessionHasErrors('asset_tag');
});

test('creating an asset requires type, name, condition and status', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.assets.store'), [])
        ->assertSessionHasErrors(['type', 'name', 'condition', 'status']);
});

test('staff cannot manage assets', function () {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)
        ->get(route('admin.assets.index'))
        ->assertForbidden();

    $this->actingAs($staff)
        ->post(route('admin.assets.store'), ['name' => 'Sneaky'])
        ->assertForbidden();
});
