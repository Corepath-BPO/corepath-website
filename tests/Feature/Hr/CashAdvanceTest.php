<?php

use App\Enums\CashAdvanceStatus;
use App\Models\CashAdvance;
use App\Models\User;
use App\Notifications\CashAdvanceReviewed;
use App\Notifications\CashAdvanceSubmitted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['cash_advance.approvers' => ['approver@corepathbpo.com']]);
});

function approver(): User
{
    return User::factory()->admin()->create(['email' => 'approver@corepathbpo.com']);
}

test('a staff member can request an advance', function () {
    Notification::fake();

    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)
        ->post(route('cash-advances.store'), [
            'amount' => 5000,
            'reason' => 'Medical bill',
            'needed_on' => now()->addWeek()->toDateString(),
        ])
        ->assertRedirect(route('cash-advances.index'));

    $advance = CashAdvance::query()->sole();

    expect($advance->user_id)->toBe($staff->id);
    expect((float) $advance->amount)->toBe(5000.0);
    expect($advance->status)->toBe(CashAdvanceStatus::Pending);
});

test('an amount and a reason are both required', function () {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)
        ->post(route('cash-advances.store'), ['amount' => '', 'reason' => ''])
        ->assertSessionHasErrors(['amount', 'reason']);

    expect(CashAdvance::query()->count())->toBe(0);
});

test('a staff member sees only their own requests', function () {
    $staff = User::factory()->staff()->create();
    $colleague = User::factory()->staff()->create();

    CashAdvance::factory()->create(['user_id' => $staff->id, 'amount' => 1000]);
    CashAdvance::factory()->create(['user_id' => $colleague->id, 'amount' => 9999]);

    $this->actingAs($staff)
        ->get(route('cash-advances.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('cash-advances/Index')
            ->has('requests', 1)
            // JSON has no float/int distinction: a whole amount arrives as 1000.
            ->where('requests.0.amount', 1000)
        );
});

test('a pending request can be withdrawn but a decided one cannot', function () {
    $staff = User::factory()->staff()->create();

    $pending = CashAdvance::factory()->create(['user_id' => $staff->id]);
    $decided = CashAdvance::factory()->approved()->create(['user_id' => $staff->id]);

    $this->actingAs($staff)
        ->delete(route('cash-advances.destroy', $pending))
        ->assertRedirect(route('cash-advances.index'));

    $this->actingAs($staff)
        ->delete(route('cash-advances.destroy', $decided))
        ->assertForbidden();

    expect(CashAdvance::query()->count())->toBe(1);
});

test('a staff member cannot withdraw someone else request', function () {
    $staff = User::factory()->staff()->create();
    $advance = CashAdvance::factory()->create(['user_id' => User::factory()->staff()]);

    $this->actingAs($staff)
        ->delete(route('cash-advances.destroy', $advance))
        ->assertForbidden();

    expect(CashAdvance::query()->count())->toBe(1);
});

/**
 * The requirement this feature exists for. An IT administrator holds every
 * module -- including Company, which owns the users screen where module
 * access is edited -- and must still not be able to read these.
 */
test('an admin who is not the named approver cannot reach the queue', function () {
    $itAdmin = User::factory()
        ->admin()
        ->withModules(['hr', 'recruitment', 'company', 'inventory'])
        ->create(['email' => 'it@corepathbpo.com']);

    CashAdvance::factory()->create();

    $this->actingAs($itAdmin)
        ->get(route('cash-advances.approvals.index'))
        ->assertNotFound();
});

test('granting every module does not open the queue', function () {
    $itAdmin = User::factory()->admin()->create(['email' => 'it@corepathbpo.com']);
    $advance = CashAdvance::factory()->create();

    // Whoever administers accounts can hand themselves any module. That is
    // exactly why the gate reads config instead.
    $itAdmin->forceFill(['module_access' => ['hr', 'recruitment', 'company', 'inventory']])->save();

    $this->actingAs($itAdmin)
        ->post(route('cash-advances.approvals.approve', $advance))
        ->assertNotFound();

    expect($advance->fresh()->status)->toBe(CashAdvanceStatus::Pending);
});

test('the named approver sees every request', function () {
    CashAdvance::factory()->count(3)->create();

    $this->actingAs(approver())
        ->get(route('cash-advances.approvals.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('cash-advances/Approvals')
            ->has('requests', 3)
        );
});

test('the approver can approve a request and the staff member is told', function () {
    Notification::fake();

    $staff = User::factory()->staff()->create();
    $advance = CashAdvance::factory()->create(['user_id' => $staff->id]);
    $reviewer = approver();

    $this->actingAs($reviewer)
        ->post(route('cash-advances.approvals.approve', $advance), ['review_note' => 'Approved for payroll.'])
        ->assertRedirect(route('cash-advances.approvals.index'));

    $advance->refresh();

    expect($advance->status)->toBe(CashAdvanceStatus::Approved);
    expect($advance->reviewed_by)->toBe($reviewer->id);
    expect($advance->review_note)->toBe('Approved for payroll.');
    expect($advance->reviewed_at)->not->toBeNull();

    Notification::assertSentTo($staff, CashAdvanceReviewed::class);
});

test('the approver can decline a request', function () {
    Notification::fake();

    $advance = CashAdvance::factory()->create();

    $this->actingAs(approver())
        ->post(route('cash-advances.approvals.decline', $advance))
        ->assertRedirect(route('cash-advances.approvals.index'));

    expect($advance->fresh()->status)->toBe(CashAdvanceStatus::Declined);
});

test('a decided request cannot be decided again', function () {
    $advance = CashAdvance::factory()->approved()->create();

    $this->actingAs(approver())
        ->post(route('cash-advances.approvals.decline', $advance))
        ->assertForbidden();

    expect($advance->fresh()->status)->toBe(CashAdvanceStatus::Approved);
});

/**
 * Leave monetization notifies every admin. Doing that here would name who
 * asked to borrow money in the inbox of everyone the pages deliberately hide
 * it from.
 */
test('submitting notifies only the named approver, not every admin', function () {
    Notification::fake();

    $reviewer = approver();
    $otherAdmin = User::factory()->admin()->create(['email' => 'it@corepathbpo.com']);
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)->post(route('cash-advances.store'), [
        'amount' => 2500,
        'reason' => 'School fees',
    ]);

    Notification::assertSentTo($reviewer, CashAdvanceSubmitted::class);
    Notification::assertNotSentTo($otherAdmin, CashAdvanceSubmitted::class);
});

test('the approver flag is shared with the frontend', function () {
    $this->actingAs(approver())
        ->get(route('cash-advances.index'))
        ->assertInertia(fn ($page) => $page->where('reviewsCashAdvances', true));

    $this->actingAs(User::factory()->staff()->create())
        ->get(route('cash-advances.index'))
        ->assertInertia(fn ($page) => $page->where('reviewsCashAdvances', false));
});

test('the approver is matched regardless of email case', function () {
    $shouty = User::factory()->admin()->create(['email' => 'APPROVER@corepathbpo.com']);

    expect($shouty->isCashAdvanceApprover())->toBeTrue();
});

test('a removed account leaves the advance standing', function () {
    $staff = User::factory()->staff()->create();
    $advance = CashAdvance::factory()->create(['user_id' => $staff->id]);

    // A money record must outlive the account of whoever asked -- the lesson
    // posts.user_id already learned, and an account really was deleted on
    // 2026-09-01.
    $staff->delete();

    expect($advance->fresh())->not->toBeNull();
    expect($advance->fresh()->user_id)->toBeNull();
});

/**
 * Every other test here fakes the notifier, which is exactly how a missing
 * notifications table went unnoticed: the database channel writes a row, and
 * without the table the send throws on the first real request. This one lets
 * the notification actually go.
 */
test('submitting really delivers to both channels', function () {
    Mail::fake();

    $reviewer = approver();
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)
        ->post(route('cash-advances.store'), ['amount' => 1500, 'reason' => 'Rent'])
        ->assertRedirect(route('cash-advances.index'));

    expect($reviewer->notifications()->count())->toBe(1);
    expect($reviewer->unreadNotifications()->count())->toBe(1);

    $payload = $reviewer->notifications()->sole()->data;

    expect($payload['requester_name'])->toBe($staff->name);
    // The amount and the reason stay out of stored payloads and mail bodies.
    expect(json_encode($payload))->not->toContain('Rent');
});

test('a decision really reaches the requester in the app', function () {
    Mail::fake();

    $staff = User::factory()->staff()->create();
    $advance = CashAdvance::factory()->create(['user_id' => $staff->id]);

    $this->actingAs(approver())
        ->post(route('cash-advances.approvals.decline', $advance));

    expect($staff->unreadNotifications()->count())->toBe(1);
    expect($staff->notifications()->sole()->data['status'])->toBe('declined');
});
