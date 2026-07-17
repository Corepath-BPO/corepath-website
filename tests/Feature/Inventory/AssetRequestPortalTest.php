<?php

use App\Enums\AccountSystem;
use App\Enums\AssetType;
use App\Enums\RequestItemKind;
use App\Enums\RequestStatus;
use App\Models\AssetRequest;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

function requesterUser(): User
{
    $user = User::factory()->create();
    Employee::factory()->create(['user_id' => $user->id]);

    return $user->fresh();
}

test('staff can submit a request with asset and account lines', function () {
    $user = requesterUser();

    $this->actingAs($user)
        ->post(route('asset-requests.store'), [
            'note' => 'Setting up my WFH desk',
            'items' => [
                ['kind' => RequestItemKind::Asset->value, 'asset_type' => AssetType::Laptop->value],
                ['kind' => RequestItemKind::Account->value, 'account_system' => AccountSystem::Vpn->value],
            ],
        ])
        ->assertRedirect(route('my-assets'));

    $request = AssetRequest::firstWhere('employee_id', $user->employee->id);
    expect($request)->not->toBeNull()
        ->and($request->status)->toBe(RequestStatus::Pending)
        ->and($request->items)->toHaveCount(2);
});

test('a request requires at least one item', function () {
    $user = requesterUser();

    $this->actingAs($user)
        ->post(route('asset-requests.store'), ['items' => []])
        ->assertSessionHasErrors('items');
});

test('an asset line requires an asset type', function () {
    $user = requesterUser();

    $this->actingAs($user)
        ->post(route('asset-requests.store'), [
            'items' => [['kind' => RequestItemKind::Asset->value]],
        ])
        ->assertSessionHasErrors('items.0.asset_type');
});

test('staff can cancel their own pending request', function () {
    $user = requesterUser();
    $request = AssetRequest::factory()->create(['employee_id' => $user->employee->id]);

    $this->actingAs($user)
        ->post(route('asset-requests.cancel', $request))
        ->assertRedirect(route('my-assets'));

    expect($request->fresh()->status)->toBe(RequestStatus::Cancelled);
});

test('staff cannot cancel someone elses request', function () {
    $user = requesterUser();
    $other = AssetRequest::factory()->create();

    $this->actingAs($user)
        ->post(route('asset-requests.cancel', $other))
        ->assertForbidden();
});

test('a non-pending request cannot be cancelled', function () {
    $user = requesterUser();
    $request = AssetRequest::factory()->approved()->create(['employee_id' => $user->employee->id]);

    $this->actingAs($user)
        ->post(route('asset-requests.cancel', $request))
        ->assertForbidden();
});

test('the my assets page lists the employee requests', function () {
    $user = requesterUser();
    AssetRequest::factory()->create(['employee_id' => $user->employee->id]);

    $this->actingAs($user)
        ->get(route('my-assets'))
        ->assertInertia(fn (Assert $page) => $page->has('requests', 1));
});
