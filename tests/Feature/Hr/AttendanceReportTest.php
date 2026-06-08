<?php

use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('an admin can view the attendance report summarised per employee', function () {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();

    TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-06-01',
        'worked_minutes' => 480,
    ]);
    TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-06-02',
        'worked_minutes' => 420,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.attendance.report', ['from' => '2026-06-01', 'to' => '2026-06-30']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/attendance/Report')
            ->has('rows', 1)
            ->where('rows.0.days_present', 2)
            ->where('rows.0.total_minutes', 900)
            ->where('totals.total_minutes', 900),
        );
});

test('an admin can download the attendance report as a pdf', function () {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->get(route('admin.attendance.report.pdf'));

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('application/pdf');
});

test('staff cannot access the attendance report', function () {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)
        ->get(route('admin.attendance.report'))
        ->assertForbidden();
});
