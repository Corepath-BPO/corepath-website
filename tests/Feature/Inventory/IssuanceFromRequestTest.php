<?php

use App\Enums\AssetStatus;
use App\Enums\RequestItemKind;
use App\Enums\RequestStatus;
use App\Models\Asset;
use App\Models\AssetRequest;
use App\Models\Employee;
use App\Models\Issuance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('the create form prefills from an approved request', function () {
    $admin = User::factory()->withModules(['inventory'])->create();
    $employee = Employee::factory()->create();
    $assetRequest = AssetRequest::factory()->approved()->create(['employee_id' => $employee->id]);
    $assetRequest->items()->create(['kind' => RequestItemKind::Asset, 'asset_type' => 'laptop']);

    $this->actingAs($admin)
        ->get(route('admin.issuances.create', ['request' => $assetRequest->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('fromRequest.id', $assetRequest->id)
            ->where('fromRequest.employee_id', $employee->id)
            ->has('fromRequest.hints', 1));
});

test('creating an issuance from an approved request fulfills and links it', function () {
    $admin = User::factory()->withModules(['inventory'])->create();
    $employee = Employee::factory()->create();
    $asset = Asset::factory()->create();
    $assetRequest = AssetRequest::factory()->approved()->create(['employee_id' => $employee->id]);

    $this->actingAs($admin)
        ->post(route('admin.issuances.store'), [
            'employee_id' => $employee->id,
            'issued_date' => '2026-07-18',
            'asset_ids' => [$asset->id],
            'request_id' => $assetRequest->id,
            'finalize' => true,
        ])
        ->assertRedirect(route('admin.issuances.index'));

    $assetRequest->refresh();
    expect($assetRequest->status)->toBe(RequestStatus::Fulfilled)
        ->and($assetRequest->issuance_id)->not->toBeNull()
        ->and($asset->fresh()->status)->toBe(AssetStatus::Assigned)
        ->and(Issuance::find($assetRequest->issuance_id))->not->toBeNull();
});

test('an unapproved request cannot be fulfilled through issuance creation', function () {
    $admin = User::factory()->withModules(['inventory'])->create();
    $employee = Employee::factory()->create();
    $assetRequest = AssetRequest::factory()->create(['employee_id' => $employee->id]);

    $this->actingAs($admin)
        ->post(route('admin.issuances.store'), [
            'employee_id' => $employee->id,
            'issued_date' => '2026-07-18',
            'request_id' => $assetRequest->id,
            'finalize' => true,
        ])
        ->assertStatus(422);

    expect(Issuance::count())->toBe(0)
        ->and($assetRequest->fresh()->status)->toBe(RequestStatus::Pending);
});
