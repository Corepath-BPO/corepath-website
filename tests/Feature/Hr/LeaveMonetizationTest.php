<?php

use App\Enums\LeaveCreditType;
use App\Enums\LeaveStatus;
use App\Models\Employee;
use App\Models\LeaveCredit;
use App\Models\LeaveMonetization;
use App\Models\User;
use App\Notifications\LeaveMonetizationReviewed;
use App\Notifications\LeaveMonetizationSubmitted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

test('a staff member can request to monetize leave credits and admins are notified', function () {
    Notification::fake();

    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create(['leave_balance' => 8]);

    $this->actingAs($employee->user)
        ->post(route('leave-monetizations.store'), [
            'days' => 3,
            'reason' => 'Year-end cash out',
        ])
        ->assertRedirect(route('leaves.index'));

    $this->assertDatabaseHas('leave_monetizations', [
        'user_id' => $employee->user_id,
        'days' => 3,
        'status' => 'pending',
    ]);

    Notification::assertSentTo($admin, LeaveMonetizationSubmitted::class);
});

test('a staff member cannot cash out more than their available credits', function () {
    $employee = Employee::factory()->create(['leave_balance' => 2]);

    $this->actingAs($employee->user)
        ->post(route('leave-monetizations.store'), ['days' => 5])
        ->assertSessionHasErrors('days');

    expect(LeaveMonetization::count())->toBe(0);
});

test('approving a cash-out request deducts the credits and notifies the staff member', function () {
    Notification::fake();

    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create(['leave_balance' => 10]);
    $request = LeaveMonetization::factory()->create([
        'user_id' => $employee->user_id,
        'days' => 4,
        'status' => LeaveStatus::Pending,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.leave-monetizations.approve', $request))
        ->assertRedirect(route('admin.leave-monetizations.index'));

    expect($employee->fresh()->leave_balance)->toBe(6.0);

    $request->refresh();
    expect($request->status)->toBe(LeaveStatus::Approved);
    expect((float) $request->leave_balance_after)->toBe(6.0);

    // The deduction traces back to the request that caused it.
    $credit = LeaveCredit::query()->latest('id')->first();
    expect($credit->type)->toBe(LeaveCreditType::Monetization);
    expect((float) $credit->days)->toBe(-4.0);
    expect($credit->source_id)->toBe($request->id);
    expect($credit->source_type)->toBe(LeaveMonetization::class);

    Notification::assertSentTo($employee->user, LeaveMonetizationReviewed::class);
});

test('rejecting a cash-out request does not change the balance', function () {
    Notification::fake();

    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create(['leave_balance' => 10]);
    $request = LeaveMonetization::factory()->create([
        'user_id' => $employee->user_id,
        'days' => 4,
        'status' => LeaveStatus::Pending,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.leave-monetizations.reject', $request), [
            'review_note' => 'Not this quarter',
        ]);

    expect($employee->fresh()->leave_balance)->toBe(10.0);
    expect($request->fresh()->status)->toBe(LeaveStatus::Rejected);

    Notification::assertSentTo($employee->user, LeaveMonetizationReviewed::class);
});

test('a staff member can withdraw their own pending cash-out request', function () {
    $employee = Employee::factory()->create(['leave_balance' => 10]);
    $request = LeaveMonetization::factory()->create([
        'user_id' => $employee->user_id,
        'status' => LeaveStatus::Pending,
    ]);

    $this->actingAs($employee->user)
        ->delete(route('leave-monetizations.destroy', $request))
        ->assertRedirect(route('leaves.index'));

    expect(LeaveMonetization::count())->toBe(0);
});

test('staff cannot review cash-out requests', function () {
    $employee = Employee::factory()->create(['leave_balance' => 10]);
    $request = LeaveMonetization::factory()->create([
        'user_id' => $employee->user_id,
        'status' => LeaveStatus::Pending,
    ]);

    $this->actingAs($employee->user)
        ->get(route('admin.leave-monetizations.index'))
        ->assertForbidden();
});

test('the owner and an admin can download the cash-out PDF but others cannot', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create(['leave_balance' => 10]);
    $other = Employee::factory()->create();
    $request = LeaveMonetization::factory()->create([
        'user_id' => $employee->user_id,
    ]);

    $this->actingAs($employee->user)
        ->get(route('leave-monetizations.form', $request))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    $this->actingAs($admin)
        ->get(route('leave-monetizations.form', $request))
        ->assertOk();

    $this->actingAs($other->user)
        ->get(route('leave-monetizations.form', $request))
        ->assertForbidden();
});
