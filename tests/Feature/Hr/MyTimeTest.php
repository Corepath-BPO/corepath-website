<?php

use App\Models\TimeEntry;
use App\Models\User;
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
