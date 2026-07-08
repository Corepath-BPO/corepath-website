<?php

use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->withoutVite());

test('the attendance index does not filter by date by default', function () {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();

    TimeEntry::factory()->for($staff)->create(['work_date' => '2026-07-08']);
    TimeEntry::factory()->for($staff)->create(['work_date' => '2026-07-09']);

    $this->actingAs($admin)
        ->get(route('admin.attendance.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/attendance/Index')
            ->where('date', '')
            ->has('entries', 2)
        );
});

test('the attendance index filters to a single day when a date is given', function () {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();

    TimeEntry::factory()->for($staff)->create(['work_date' => '2026-07-08']);
    TimeEntry::factory()->for($staff)->create(['work_date' => '2026-07-09']);

    $this->actingAs($admin)
        ->get(route('admin.attendance.index', ['date' => '2026-07-08']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/attendance/Index')
            ->where('date', '2026-07-08')
            ->has('entries', 1)
            ->where('entries.0.work_date', '2026-07-08')
        );
});
