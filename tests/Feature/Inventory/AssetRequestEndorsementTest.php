<?php

use App\Enums\AssetType;
use App\Enums\RequestItemKind;
use App\Enums\RequestStatus;
use App\Models\AssetRequest;
use App\Models\Employee;
use App\Models\User;
use App\Notifications\AssetRequestSubmitted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/**
 * A pending request from a staff member who reports to $supervisor.
 */
function requestFromReportOf(User $supervisor): AssetRequest
{
    return AssetRequest::factory()->create([
        'employee_id' => Employee::factory()->create(['supervisor_id' => $supervisor->id])->id,
    ]);
}

test('filing a request tags the requester\'s supervisor', function () {
    Notification::fake();

    $supervisor = User::factory()->staff()->create();
    $staff = User::factory()->create();
    Employee::factory()->for($staff)->create(['supervisor_id' => $supervisor->id]);

    $this->actingAs($staff)
        ->post(route('asset-requests.store'), [
            'items' => [['kind' => RequestItemKind::Asset->value, 'asset_type' => AssetType::Laptop->value]],
        ])
        ->assertRedirect(route('my-assets'));

    Notification::assertSentTo($supervisor, AssetRequestSubmitted::class);
});

test('inventory cannot act on a request until the supervisor endorses it', function () {
    $supervisor = User::factory()->staff()->create();
    $assetRequest = requestFromReportOf($supervisor);
    $admin = User::factory()->withModules(['inventory'])->create();

    $this->actingAs($admin)
        ->get(route('admin.requests.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('pendingAssetRequests', 0)
            ->where('requests.0.awaiting_supervisor', true)
            ->where('requests.0.can_decide', false));

    $this->actingAs($admin)->post(route('admin.requests.approve', $assetRequest))->assertForbidden();
    $this->actingAs($admin)
        ->post(route('admin.requests.reject', $assetRequest), ['decision_reason' => 'No'])
        ->assertForbidden();

    expect($assetRequest->fresh()->status)->toBe(RequestStatus::Pending);
});

test('a supervisor endorses their report\'s request and it reaches inventory', function () {
    $supervisor = User::factory()->staff()->create();
    $assetRequest = requestFromReportOf($supervisor);

    $this->actingAs($supervisor)
        ->get(route('asset-approvals.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('asset-requests/Approvals')
            ->has('requests', 1)
            ->where('assetApprovalsAwaitingMe', 1));

    $this->actingAs($supervisor)
        ->post(route('asset-approvals.endorse', $assetRequest), [])
        ->assertSessionHasErrors('endorsement_note');

    expect($assetRequest->fresh()->endorsed_at)->toBeNull();

    $this->actingAs($supervisor)
        ->post(route('asset-approvals.endorse', $assetRequest), ['endorsement_note' => 'Needs a second monitor for QA work'])
        ->assertRedirect(route('asset-approvals.index'));

    $assetRequest->refresh();

    expect($assetRequest->endorsed_by_user_id)->toBe($supervisor->id)
        ->and($assetRequest->endorsement_note)->toBe('Needs a second monitor for QA work')
        ->and($assetRequest->endorsed_at)->not->toBeNull()
        ->and($assetRequest->status)->toBe(RequestStatus::Pending);

    $admin = User::factory()->withModules(['inventory'])->create();

    $this->actingAs($admin)
        ->post(route('admin.requests.approve', $assetRequest))
        ->assertRedirect(route('admin.issuances.create', ['request' => $assetRequest->id]));

    expect($assetRequest->fresh()->status)->toBe(RequestStatus::Approved);
});

test('a supervisor rejecting a request closes it before inventory', function () {
    $supervisor = User::factory()->staff()->create();
    $assetRequest = requestFromReportOf($supervisor);

    $this->actingAs($supervisor)
        ->post(route('asset-approvals.reject', $assetRequest), [])
        ->assertSessionHasErrors('decision_reason');

    $this->actingAs($supervisor)
        ->post(route('asset-approvals.reject', $assetRequest), ['decision_reason' => 'Use the shared unit'])
        ->assertRedirect(route('asset-approvals.index'));

    $assetRequest->refresh();

    expect($assetRequest->status)->toBe(RequestStatus::Rejected)
        ->and($assetRequest->reviewed_by_user_id)->toBe($supervisor->id)
        ->and($assetRequest->decision_reason)->toBe('Use the shared unit');
});

test('a supervisor cannot endorse someone else\'s report or endorse twice', function () {
    $supervisor = User::factory()->staff()->create();
    requestFromReportOf($supervisor);
    $otherRequest = requestFromReportOf(User::factory()->staff()->create());

    $this->actingAs($supervisor)
        ->post(route('asset-approvals.endorse', $otherRequest), ['endorsement_note' => 'Fine'])
        ->assertForbidden();

    $endorsed = requestFromReportOf($supervisor);
    $endorsed->update(['endorsed_by_user_id' => $supervisor->id, 'endorsed_at' => now()]);

    $this->actingAs($supervisor)
        ->post(route('asset-approvals.endorse', $endorsed), ['endorsement_note' => 'Fine'])
        ->assertForbidden();
});

test('staff can no longer cancel a request once it is endorsed', function () {
    $supervisor = User::factory()->staff()->create();
    $assetRequest = requestFromReportOf($supervisor);
    $assetRequest->update(['endorsed_by_user_id' => $supervisor->id, 'endorsed_at' => now()]);

    $this->actingAs($assetRequest->employee->user)
        ->post(route('asset-requests.cancel', $assetRequest))
        ->assertForbidden();

    expect($assetRequest->fresh()->status)->toBe(RequestStatus::Pending);
});

test('someone who supervises nobody has no queue to open', function () {
    $this->actingAs(User::factory()->staff()->create())
        ->get(route('asset-approvals.index'))
        ->assertForbidden();
});

test('an inventory admin who is the requester\'s supervisor endorses by deciding', function () {
    $admin = User::factory()->withModules(['inventory'])->create();
    $assetRequest = requestFromReportOf($admin);

    $this->actingAs($admin)
        ->post(route('admin.requests.approve', $assetRequest))
        ->assertRedirect();

    $assetRequest->refresh();

    expect($assetRequest->status)->toBe(RequestStatus::Approved)
        ->and($assetRequest->endorsed_by_user_id)->toBe($admin->id);
});

test('only the supervisor and Inventory can comment, not the requester', function () {
    $supervisor = User::factory()->staff()->create();
    $assetRequest = requestFromReportOf($supervisor);
    $requester = $assetRequest->employee->user;
    $inventory = User::factory()->withModules(['inventory'])->create();

    foreach ([$supervisor, $inventory] as $author) {
        $this->actingAs($author)
            ->post(route('asset-requests.comments.store', $assetRequest), ['body' => "From {$author->name}"])
            ->assertRedirect();
    }

    foreach ([$requester, User::factory()->staff()->create()] as $outsider) {
        $this->actingAs($outsider)
            ->post(route('asset-requests.comments.store', $assetRequest), ['body' => 'Hello'])
            ->assertForbidden();
    }

    $this->actingAs($supervisor)
        ->post(route('asset-requests.comments.store', $assetRequest), ['body' => ''])
        ->assertSessionHasErrors('body');

    expect($assetRequest->comments()->count())->toBe(2);
});

test('a requester with Inventory access still cannot comment on their own request', function () {
    $assetRequest = requestFromReportOf(User::factory()->staff()->create());
    $requester = $assetRequest->employee->user;
    $requester->update(['is_admin' => true, 'role' => 'admin', 'module_access' => ['inventory']]);

    $this->actingAs($requester->refresh())
        ->post(route('asset-requests.comments.store', $assetRequest), ['body' => 'Approving myself'])
        ->assertForbidden();
});

test('the requester sees the thread on their Assets page but no comment box', function () {
    $assetRequest = requestFromReportOf(User::factory()->staff()->create());

    $this->actingAs($assetRequest->employee->user)
        ->get(route('my-assets'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('requests.0.can_comment', false));
});

test('a closed request takes no more comments', function () {
    $supervisor = User::factory()->staff()->create();
    $assetRequest = requestFromReportOf($supervisor);
    $assetRequest->update(['status' => RequestStatus::Cancelled]);

    $this->actingAs($supervisor)
        ->post(route('asset-requests.comments.store', $assetRequest), ['body' => 'Too late'])
        ->assertForbidden();
});

test('the thread reads in order with each person\'s role', function () {
    $supervisor = User::factory()->staff()->create();
    $assetRequest = requestFromReportOf($supervisor);
    $assetRequest->update(['note' => 'My laptop lags.']);
    $this->travel(1)->minutes();
    $assetRequest->update(['endorsed_by_user_id' => $supervisor->id, 'endorsed_at' => now(), 'endorsement_note' => 'Needed for builds.']);
    $this->travel(1)->minutes();
    $inventory = User::factory()->withModules(['inventory'])->create();
    $assetRequest->comments()->create(['user_id' => $inventory->id, 'body' => 'A 16GB unit OK?']);

    $this->actingAs($inventory)
        ->get(route('admin.requests.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('requests.0.can_comment', true)
            ->where('requests.0.thread.0.role', 'Requester')
            ->where('requests.0.thread.0.body', 'My laptop lags.')
            ->where('requests.0.thread.1.kind', 'endorsement')
            ->where('requests.0.thread.1.role', 'Supervisor')
            ->where('requests.0.thread.2.role', 'Inventory')
            ->where('requests.0.thread.2.body', 'A 16GB unit OK?'));
});
