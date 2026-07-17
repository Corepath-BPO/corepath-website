<?php

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Enums\AssetType;
use App\Enums\IssuanceStatus;
use App\Models\Account;
use App\Models\Asset;
use App\Models\Employee;
use App\Models\Issuance;
use App\Models\IssuanceItem;

it('casts asset enum columns', function () {
    $asset = Asset::factory()->create([
        'type' => AssetType::Laptop,
        'condition' => AssetCondition::New,
        'status' => AssetStatus::Available,
    ]);

    expect($asset->type)->toBe(AssetType::Laptop)
        ->and($asset->condition)->toBe(AssetCondition::New)
        ->and($asset->status)->toBe(AssetStatus::Available);
});

it('scopes to available assets only', function () {
    Asset::factory()->create();
    Asset::factory()->assigned()->create();
    Asset::factory()->retired()->create();

    expect(Asset::available()->count())->toBe(1);
});

it('resolves the current issuance item as the unreturned line', function () {
    $asset = Asset::factory()->assigned()->create();
    $returned = IssuanceItem::factory()->returned()->create(['asset_id' => $asset->id]);
    $current = IssuanceItem::factory()->create(['asset_id' => $asset->id]);

    expect($asset->currentIssuanceItem()->id)->toBe($current->id);
});

it('returns null current issuance item once everything is returned', function () {
    $asset = Asset::factory()->create();
    IssuanceItem::factory()->returned()->create(['asset_id' => $asset->id]);

    expect($asset->currentIssuanceItem())->toBeNull();
});

it('wires issuance relationships', function () {
    $issuance = Issuance::factory()->create();
    IssuanceItem::factory()->count(2)->create(['issuance_id' => $issuance->id]);
    Account::factory()->create([
        'issuance_id' => $issuance->id,
        'employee_id' => $issuance->employee_id,
    ]);

    expect($issuance->items)->toHaveCount(2)
        ->and($issuance->accounts)->toHaveCount(1)
        ->and($issuance->employee)->toBeInstanceOf(Employee::class)
        ->and($issuance->status)->toBe(IssuanceStatus::Pending);
});

it('wires employee inverse relationships', function () {
    $employee = Employee::factory()->create();
    Issuance::factory()->create(['employee_id' => $employee->id]);
    Account::factory()->count(3)->create(['employee_id' => $employee->id]);

    expect($employee->issuances)->toHaveCount(1)
        ->and($employee->accounts)->toHaveCount(3);
});

it('scopes to active (non-revoked) accounts', function () {
    Account::factory()->count(2)->create();
    Account::factory()->revoked()->create();

    expect(Account::active()->count())->toBe(2);
});
