<?php

use App\Enums\OvertimeStatus;
use App\Models\Employee;
use App\Models\OvertimeRequest;
use App\Models\TimeEntry;
use App\Models\User;
use App\Notifications\OvertimeRequestSubmitted;
use App\Notifications\OvertimeReviewed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/**
 * A staff member reporting to a supervisor, ready to file overtime.
 *
 * @return array{0: User, 1: User}
 */
function staffReportingToFor(User $supervisor): array
{
    $staff = User::factory()->staff()->create();
    Employee::factory()->for($staff)->create(['supervisor_id' => $supervisor->id]);

    return [$staff, $supervisor];
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function overtimePayload(array $overrides = []): array
{
    return [
        'work_date' => '2026-07-13',
        'started_at' => '18:00',
        'ended_at' => '21:00',
        'reason' => 'Client escalation',
        ...$overrides,
    ];
}

/*
|--------------------------------------------------------------------------
| Filing
|--------------------------------------------------------------------------
*/

test('a staff member files overtime and it lands pending with its hours worked out', function () {
    Notification::fake();
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)->post(route('overtime.store'), overtimePayload())
        ->assertRedirect(route('overtime.index'));

    $overtime = OvertimeRequest::query()->sole();

    expect($overtime->user_id)->toBe($staff->id)
        ->and($overtime->status)->toBe(OvertimeStatus::Pending)
        ->and((float) $overtime->hours)->toBe(3.0)
        ->and($overtime->started_at->format('Y-m-d H:i'))->toBe('2026-07-13 18:00')
        ->and($overtime->ended_at->format('Y-m-d H:i'))->toBe('2026-07-13 21:00');
});

test('overtime running past midnight rolls its end onto the next day', function () {
    Notification::fake();
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)->post(route('overtime.store'), overtimePayload([
        'started_at' => '22:00',
        'ended_at' => '02:00',
    ]));

    $overtime = OvertimeRequest::query()->sole();

    expect($overtime->ended_at->toDateString())->toBe('2026-07-14')
        ->and((float) $overtime->hours)->toBe(4.0);
});

test('a window that ends when it starts is rejected', function () {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)
        ->post(route('overtime.store'), overtimePayload(['ended_at' => '18:00']))
        ->assertSessionHasErrors('ended_at');

    expect(OvertimeRequest::query()->count())->toBe(0);
});

test('a window longer than sixteen hours is rejected as a typo', function () {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)
        ->post(route('overtime.store'), overtimePayload([
            'started_at' => '01:00',
            'ended_at' => '00:00',
        ]))
        ->assertSessionHasErrors('ended_at');

    expect(OvertimeRequest::query()->count())->toBe(0);
});

test('an employee withdraws their own pending request but not a decided one', function () {
    $staff = User::factory()->staff()->create();
    $pending = OvertimeRequest::factory()->for($staff)->create();
    $approved = OvertimeRequest::factory()->for($staff)->approved()->create();

    $this->actingAs($staff)->delete(route('overtime.destroy', $pending))->assertRedirect();
    $this->actingAs($staff)->delete(route('overtime.destroy', $approved))->assertForbidden();

    expect(OvertimeRequest::query()->pluck('id')->all())->toBe([$approved->id]);
});

test('an employee cannot withdraw somebody else\'s request', function () {
    $staff = User::factory()->staff()->create();
    $other = User::factory()->staff()->create();
    $overtime = OvertimeRequest::factory()->for($other)->create();

    $this->actingAs($staff)->delete(route('overtime.destroy', $overtime))->assertForbidden();

    expect(OvertimeRequest::query()->count())->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Where a request goes
|--------------------------------------------------------------------------
*/

test('a request goes to the supervisor, not to every admin', function () {
    Notification::fake();

    $supervisor = User::factory()->staff()->create();
    $unrelatedAdmin = User::factory()->withModules(['recruitment'])->create();
    [$staff] = staffReportingToFor($supervisor);

    $this->actingAs($staff)->post(route('overtime.store'), overtimePayload());

    Notification::assertSentTo($supervisor, OvertimeRequestSubmitted::class);
    Notification::assertNotSentTo($unrelatedAdmin, OvertimeRequestSubmitted::class);
});

test('HR is copied even when a supervisor decides it', function () {
    Notification::fake();

    $supervisor = User::factory()->staff()->create();
    $hr = User::factory()->withModules(['hr'])->create();
    [$staff] = staffReportingToFor($supervisor);

    $this->actingAs($staff)->post(route('overtime.store'), overtimePayload());

    Notification::assertSentTo([$supervisor, $hr], OvertimeRequestSubmitted::class);
});

test('a request from someone with no supervisor goes to the admins', function () {
    Notification::fake();

    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();
    Employee::factory()->for($staff)->create(['supervisor_id' => null]);

    $this->actingAs($staff)->post(route('overtime.store'), overtimePayload());

    Notification::assertSentTo($admin, OvertimeRequestSubmitted::class);
});

/*
|--------------------------------------------------------------------------
| The supervisor's queue
|--------------------------------------------------------------------------
*/

test('a supervisor sees only their own reports and can approve', function () {
    Notification::fake();

    $supervisor = User::factory()->staff()->create();
    [$staff] = staffReportingToFor($supervisor);
    $stranger = User::factory()->staff()->create();
    $mine = OvertimeRequest::factory()->for($staff)->create();
    OvertimeRequest::factory()->for($stranger)->create();

    $this->actingAs($supervisor)->get(route('overtime-approvals.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('overtime/Approvals')
            ->has('requests', 1)
            ->where('requests.0.id', $mine->id)
        );

    $this->actingAs($supervisor)
        ->post(route('overtime-approvals.approve', $mine), ['review_note' => 'Needed for the cutover'])
        ->assertRedirect(route('overtime-approvals.index'));

    $mine->refresh();

    expect($mine->status)->toBe(OvertimeStatus::Approved)
        ->and($mine->reviewed_by)->toBe($supervisor->id)
        ->and($mine->review_note)->toBe('Needed for the cutover')
        ->and($mine->reviewed_at)->not->toBeNull();

    Notification::assertSentTo($staff, OvertimeReviewed::class);
});

test('someone who supervises nobody has no queue to open', function () {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)->get(route('overtime-approvals.index'))->assertForbidden();
});

test('a supervisor cannot decide a request that is not their report\'s', function () {
    $supervisor = User::factory()->staff()->create();
    staffReportingToFor($supervisor);
    $stranger = User::factory()->staff()->create();
    $theirs = OvertimeRequest::factory()->for($stranger)->create();

    $this->actingAs($supervisor)
        ->post(route('overtime-approvals.approve', $theirs))
        ->assertForbidden();

    expect($theirs->refresh()->status)->toBe(OvertimeStatus::Pending);
});

test('a decided request cannot be decided again', function () {
    Notification::fake();

    $supervisor = User::factory()->staff()->create();
    [$staff] = staffReportingToFor($supervisor);
    $overtime = OvertimeRequest::factory()->for($staff)->approved()->create();

    $this->actingAs($supervisor)
        ->post(route('overtime-approvals.reject', $overtime))
        ->assertForbidden();

    expect($overtime->refresh()->status)->toBe(OvertimeStatus::Approved);
});

/*
|--------------------------------------------------------------------------
| HR's queue
|--------------------------------------------------------------------------
*/

test('HR sees the period and can override a supervisor who has not acted', function () {
    Notification::fake();

    $hr = User::factory()->withModules(['hr'])->create();
    $supervisor = User::factory()->staff()->create();
    [$staff] = staffReportingToFor($supervisor);
    $overtime = OvertimeRequest::factory()->for($staff)->create([
        'work_date' => '2026-07-13',
        'started_at' => '2026-07-13 18:00:00',
        'ended_at' => '2026-07-13 21:00:00',
        'hours' => 3,
    ]);

    $this->actingAs($hr)
        ->get(route('admin.overtime-requests.index', ['from' => '2026-07-01', 'to' => '2026-07-31']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/overtime/Index')
            ->has('requests', 1)
            ->where('totals.pending', 1)
        );

    $this->actingAs($hr)->post(route('admin.overtime-requests.approve', $overtime));

    expect($overtime->refresh()->status)->toBe(OvertimeStatus::Approved)
        ->and($overtime->reviewed_by)->toBe($hr->id);
});

test('staff cannot reach the HR queue', function () {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)->get(route('admin.overtime-requests.index'))->assertForbidden();
});

test('HR ticks approved hours off for payroll and can take the tick back', function () {
    $hr = User::factory()->withModules(['hr'])->create();
    $staff = User::factory()->staff()->create();
    $overtime = OvertimeRequest::factory()->for($staff)->approved()->create();

    $this->actingAs($hr)->post(route('admin.overtime-requests.process', $overtime));

    $overtime->refresh();

    expect($overtime->isPayrollProcessed())->toBeTrue()
        ->and($overtime->payroll_processed_by)->toBe($hr->id)
        // The stamp is bookkeeping: the answer the employee was given stands.
        ->and($overtime->status)->toBe(OvertimeStatus::Approved);

    $this->actingAs($hr)->post(route('admin.overtime-requests.process', $overtime));

    expect($overtime->refresh()->isPayrollProcessed())->toBeFalse();
});

test('pending overtime cannot be handed to payroll', function () {
    $hr = User::factory()->withModules(['hr'])->create();
    $staff = User::factory()->staff()->create();
    $overtime = OvertimeRequest::factory()->for($staff)->create();

    $this->actingAs($hr)
        ->post(route('admin.overtime-requests.process', $overtime))
        ->assertForbidden();

    expect($overtime->refresh()->isPayrollProcessed())->toBeFalse();
});

/*
|--------------------------------------------------------------------------
| The punches shown beside the claim
|--------------------------------------------------------------------------
*/

test('the approver is shown how much of the window was actually punched', function () {
    $supervisor = User::factory()->staff()->create();
    [$staff] = staffReportingToFor($supervisor);

    // Worked 8 AM to 8 PM with an hour's break at noon, so the 6-9 PM claim is
    // covered for two of its three hours.
    TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-07-13',
        'clock_in_at' => '2026-07-13 08:00:00',
        'meal_break_start_at' => '2026-07-13 12:00:00',
        'meal_break_end_at' => '2026-07-13 13:00:00',
        'clock_out_at' => '2026-07-13 20:00:00',
    ]);

    OvertimeRequest::factory()->for($staff)->create([
        'work_date' => '2026-07-13',
        'started_at' => '2026-07-13 18:00:00',
        'ended_at' => '2026-07-13 21:00:00',
        'hours' => 3,
    ]);

    $this->actingAs($supervisor)->get(route('overtime-approvals.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('requests.0.attendance.covered', '2h')
            ->where('requests.0.attendance.covers_request', false)
            ->where('requests.0.attendance.worked', '11h')
            ->has('requests.0.attendance.shifts', 1)
        );
});

test('a break inside the window is not counted as overtime worked', function () {
    $supervisor = User::factory()->staff()->create();
    [$staff] = staffReportingToFor($supervisor);

    TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-07-13',
        'clock_in_at' => '2026-07-13 17:00:00',
        'meal_break_start_at' => '2026-07-13 19:00:00',
        'meal_break_end_at' => '2026-07-13 19:30:00',
        'clock_out_at' => '2026-07-13 22:00:00',
    ]);

    OvertimeRequest::factory()->for($staff)->create([
        'work_date' => '2026-07-13',
        'started_at' => '2026-07-13 18:00:00',
        'ended_at' => '2026-07-13 21:00:00',
        'hours' => 3,
    ]);

    $this->actingAs($supervisor)->get(route('overtime-approvals.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('requests.0.attendance.covered', '2h 30m')
        );
});

test('a day with no punches at all says so rather than showing a zero', function () {
    $supervisor = User::factory()->staff()->create();
    [$staff] = staffReportingToFor($supervisor);
    OvertimeRequest::factory()->for($staff)->create();

    $this->actingAs($supervisor)->get(route('overtime-approvals.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('requests.0.attendance.has_punches', false)
        );
});

test('each queue shows when the request was filed, apart from the day it claims for', function () {
    $supervisor = User::factory()->staff()->create();
    [$staff] = staffReportingToFor($supervisor);

    $this->travelTo('2026-07-15 09:42:00');
    OvertimeRequest::factory()->for($staff)->create(['work_date' => '2026-07-13']);

    $this->actingAs($supervisor)->get(route('overtime-approvals.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('requests.0.filed_at_label', 'Wed Jul 15, 2026')
            ->where('requests.0.filed_at_time', '9:42 AM')
        );
});
