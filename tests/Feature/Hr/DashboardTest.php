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
            // Queues HR has to empty, and the month's birthdays and work
            // anniversaries. The upcoming-leave and pending-request lists were
            // removed: the calendar page and the queues themselves show those.
            ->has('attention.pendingLeaves')
            ->has('attention.missingJobDescription')
            ->has('celebrations.birthdays')
            ->has('celebrations.anniversaries')
            ->missing('upcomingLeaves')
            ->missing('pendingLeaveRequests')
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

/**
 * Both counts are gaps nobody is notified about, so the dashboard is the only
 * thing that surfaces them.
 */
test('the dashboard counts staff with no job description on file', function () {
    $admin = User::factory()->admin()->create();

    Employee::factory()->create();
    Employee::factory()->create(['job_description' => [['title' => 'Overview', 'body' => '<p>Runs the desk.</p>']]]);
    Employee::factory()->create(['job_description_path' => 'job-descriptions/x.pdf']);

    $this->actingAs($admin)
        ->get(route('admin.hr.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('attention.missingJobDescription', 1)
            ->etc(),
        );
});

test('the dashboard lists this month’s birthdays and work anniversaries', function () {
    $admin = User::factory()->admin()->create();

    Employee::factory()->create([
        'birthdate' => now()->subYears(30)->startOfMonth(),
        'hire_date' => now()->subYears(3)->startOfMonth(),
    ]);
    // Another month: neither list should pick this one up.
    Employee::factory()->create([
        'birthdate' => now()->addMonths(3)->subYears(28),
        'hire_date' => now()->addMonths(3)->subYears(2),
    ]);

    $this->actingAs($admin)
        ->get(route('admin.hr.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('celebrations.birthdays', 1)
            ->has('celebrations.anniversaries', 1)
            ->where('celebrations.anniversaries.0.years', 3)
            ->etc(),
        );
});
