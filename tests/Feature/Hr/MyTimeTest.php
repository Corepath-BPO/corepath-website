<?php

use App\Models\Employee;
use App\Models\TimeEntry;
use App\Models\User;
use App\Models\WorkShift;
use App\Models\WorkShiftAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('any authenticated user can open the my-time page', function () {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)
        ->get(route('my-time'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('MyTime')
            ->has('today'),
        );
});

test('an admin who is also clocking can run their own attendance', function () {
    $admin = User::factory()->admin()->create();

    // Admins reach the personal time clock just like staff.
    $this->actingAs($admin)->get(route('my-time'))->assertOk();

    $this->actingAs($admin)
        ->post(route('time-clock.punch-in'))
        ->assertRedirect();

    expect(TimeEntry::where('user_id', $admin->id)->whereNotNull('clock_in_at')->exists())
        ->toBeTrue();
});

test('the time clock status is shared for the header toggle', function () {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)
        ->get(route('my-time'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('timeClock.status', 'not_started'),
        );

    $this->actingAs($staff)->post(route('time-clock.punch-in'));

    $this->actingAs($staff)
        ->get(route('my-time'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('timeClock.status', 'working'),
        );
});

test('the meal break timer is shared only while on break, with a 30 minute default', function () {
    $staff = User::factory()->staff()->create();
    $startedAt = now()->subMinutes(10)->startOfSecond();

    TimeEntry::create([
        'user_id' => $staff->id,
        'work_date' => today(),
        'clock_in_at' => now()->subHours(3),
        'meal_break_start_at' => $startedAt,
    ]);

    $this->actingAs($staff)
        ->get(route('my-time'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('timeClock.status', 'on_break')
            ->where('timeClock.meal_break.started_at', $startedAt->getTimestampMs())
            ->where('timeClock.meal_break.allowed_minutes', TimeEntry::DEFAULT_MEAL_BREAK_MINUTES),
        );

    $this->actingAs($staff)->post(route('time-clock.break-end'));

    $this->actingAs($staff)
        ->get(route('my-time'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('timeClock.status', 'working')
            ->missing('timeClock.meal_break'),
        );
});

test('the meal break timer counts down from the assigned shift\'s break', function () {
    $staff = User::factory()->staff()->create();
    $employee = Employee::factory()->create(['user_id' => $staff->id]);
    WorkShiftAssignment::factory()->create([
        'employee_id' => $employee->id,
        'work_shift_id' => WorkShift::factory()->create(['break_minutes' => 45])->id,
    ]);

    TimeEntry::create([
        'user_id' => $staff->id,
        'work_date' => today(),
        'clock_in_at' => now()->subHours(3),
        'meal_break_start_at' => now()->subMinutes(5),
    ]);

    $this->actingAs($staff)
        ->get(route('my-time'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('timeClock.meal_break.allowed_minutes', 45),
        );
});
