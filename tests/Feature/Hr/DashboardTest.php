<?php

use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('an admin sees the HR dashboard with workforce stats', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.hr.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/dashboards/Hr')
            ->has('hr')
            ->has('pendingLeaveRequests')
            // The mini calendar moved out to the HR calendar page, and
            // announcements to the header bell, so neither is a prop here.
            ->missing('calendar')
            ->missing('announcements')
            ->etc(),
        );
});

test('a staff member sees the self-service dashboard with a time clock', function () {
    $staff = User::factory()->staff()->create();
    $staff->employee()->create([]);

    $this->actingAs($staff)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('staff/Dashboard')
            ->has('today')
            ->has('leaveSummary'),
        );
});

test('staff reach the personal dashboard but not the admin module dashboards', function () {
    $employee = Employee::factory()->create();

    $this->actingAs($employee->user)->get(route('dashboard'))->assertOk();

    // The sidebar must never link staff here. It used to: the workspace
    // defaulted to 'hr' for everyone, so their Dashboard link resolved to
    // /admin/hr and returned 403.
    foreach (['admin.hr.dashboard', 'admin.company.dashboard', 'admin.inventory.dashboard', 'admin.recruitment.dashboard'] as $route) {
        $this->actingAs($employee->user)->get(route($route))->assertForbidden();
    }
});
