<?php

use App\Enums\LeaveStatus;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

afterEach(fn () => Carbon::setTestNow());

it('shows every staff leave for the month, plus upcoming and past', function (): void {
    Carbon::setTestNow('2026-07-15');

    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create(['name' => 'Rosa Alvarez']);
    Employee::factory()->create(['user_id' => $staff->id]);

    // In the visible month and still to come.
    LeaveRequest::factory()->create([
        'user_id' => $staff->id,
        'status' => LeaveStatus::Approved->value,
        'start_date' => '2026-07-20', 'end_date' => '2026-07-22', 'days' => 3,
    ]);
    // Already finished, so it belongs to the history list.
    LeaveRequest::factory()->create([
        'user_id' => $staff->id,
        'status' => LeaveStatus::Rejected->value,
        'start_date' => '2026-05-04', 'end_date' => '2026-05-04', 'days' => 1,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.hr.calendar'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/hr/Calendar')
            ->where('monthLabel', 'July 2026')
            // The grid holds only the leave overlapping July.
            ->has('events', 1)
            ->where('events.0.employee_name', 'Rosa Alvarez')
            ->has('upcoming', 1)
            // History keeps every outcome, disapprovals included.
            ->has('history', 1)
            ->where('history.0.status_label', 'Disapproved'),
        );
});

it('follows the month query parameter', function (): void {
    Carbon::setTestNow('2026-07-15');

    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.hr.calendar', ['month' => '2026-09']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('monthLabel', 'September 2026')
            ->where('prevMonth', '2026-08')
            ->where('nextMonth', '2026-10'),
        );
});

it('is closed to staff', function (): void {
    $staff = User::factory()->staff()->create();
    $staff->employee()->create([]);

    $this->actingAs($staff)
        ->get(route('admin.hr.calendar'))
        ->assertForbidden();
});
