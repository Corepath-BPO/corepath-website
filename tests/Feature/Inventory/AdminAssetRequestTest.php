<?php

use App\Enums\RequestStatus;
use App\Models\AssetRequest;
use App\Models\AssetRequestItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

function inventoryAdmin(): User
{
    return User::factory()->withModules(['inventory'])->create();
}

test('an inventory admin can view the requests queue', function () {
    $admin = inventoryAdmin();
    $assetRequest = AssetRequest::factory()->create();
    AssetRequestItem::factory()->create(['asset_request_id' => $assetRequest->id]);

    $this->actingAs($admin)
        ->get(route('admin.requests.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/requests/Index')
            ->has('requests', 1));
});

test('an inventory admin can reject a request with a reason', function () {
    $admin = inventoryAdmin();
    $assetRequest = AssetRequest::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.requests.reject', $assetRequest), ['decision_reason' => 'Use the shared unit'])
        ->assertRedirect(route('admin.requests.index'));

    $assetRequest->refresh();

    expect($assetRequest->status)->toBe(RequestStatus::Rejected)
        ->and($assetRequest->reviewed_by_user_id)->toBe($admin->id)
        ->and($assetRequest->decision_reason)->toBe('Use the shared unit');
});

test('rejecting a request requires a reason', function () {
    $admin = inventoryAdmin();
    $assetRequest = AssetRequest::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.requests.reject', $assetRequest), [])
        ->assertSessionHasErrors('decision_reason');
});

test('approving a request opens the prefilled issuance form', function () {
    $admin = inventoryAdmin();
    $assetRequest = AssetRequest::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.requests.approve', $assetRequest))
        ->assertRedirect(route('admin.issuances.create', ['request' => $assetRequest->id]));

    expect($assetRequest->fresh()->status)->toBe(RequestStatus::Approved);
});

test('only pending requests can be acted on', function () {
    $admin = inventoryAdmin();
    $assetRequest = AssetRequest::factory()->fulfilled()->create();

    $this->actingAs($admin)
        ->post(route('admin.requests.approve', $assetRequest))
        ->assertForbidden();
});

test('a non-inventory admin cannot access requests', function () {
    $admin = User::factory()->withModules(['hr'])->create();

    $this->actingAs($admin)
        ->get(route('admin.requests.index'))
        ->assertForbidden();
});

test('pending requests are shared only with inventory admins', function () {
    $inventoryAdmin = inventoryAdmin();
    AssetRequest::factory()->count(2)->create();
    AssetRequest::factory()->approved()->create();

    $this->actingAs($inventoryAdmin)
        ->get(route('admin.requests.index'))
        ->assertInertia(fn (Assert $page) => $page->where('pendingAssetRequests', 2));

    $hrAdmin = User::factory()->withModules(['hr'])->create();

    $this->actingAs($hrAdmin)
        ->get(route('admin.staff.index'))
        ->assertInertia(fn (Assert $page) => $page->where('pendingAssetRequests', 0));
});
