<?php

use App\Enums\EmploymentStatus;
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

/**
 * Every queue on this page is work for HR to do, and there is no work left to
 * do for somebody who has left. A queue that cannot be emptied stops being
 * read, and these three could never be emptied: the employee row stays on
 * file forever.
 */
test('the needs-attention queues leave out staff who have left', function () {
    $admin = User::factory()->admin()->create();

    Employee::factory()
        ->for(User::factory()->staff()->state(['onboarded_at' => null]))
        ->create([
            'job_description' => null,
            'job_description_path' => null,
            'declaration_required' => true,
            'file_submitted_at' => null,
        ]);

    Employee::factory()
        ->for(User::factory()->staff()->state(['onboarded_at' => null]))
        ->create([
            'employment_status' => EmploymentStatus::Resigned,
            'job_description' => null,
            'job_description_path' => null,
            'declaration_required' => true,
            'file_submitted_at' => null,
        ]);

    $this->actingAs($admin)
        ->get(route('admin.hr.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('attention.missingJobDescription', 1)
            ->where('attention.awaitingDeclaration', 1)
            ->where('attention.notOnboarded', 1)
            ->etc(),
        );
});

test('the month’s celebrations leave out staff who have left', function () {
    $admin = User::factory()->admin()->create();

    Employee::factory()->create([
        'birthdate' => now()->subYears(30)->startOfMonth(),
        'hire_date' => now()->subYears(3)->startOfMonth(),
    ]);
    Employee::factory()->create([
        'employment_status' => EmploymentStatus::EndOfContract,
        'birthdate' => now()->subYears(41)->startOfMonth(),
        'hire_date' => now()->subYears(5)->startOfMonth(),
    ]);

    $this->actingAs($admin)
        ->get(route('admin.hr.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('celebrations.birthdays', 1)
            ->has('celebrations.anniversaries', 1)
            ->etc(),
        );
});

test('leave cannot be filed on behalf of someone who has left', function () {
    $admin = User::factory()->admin()->create();

    $staying = User::factory()->staff()->create();
    Employee::factory()->for($staying)->create();

    $gone = User::factory()->staff()->create();
    Employee::factory()->for($gone)->create([
        'employment_status' => EmploymentStatus::Resigned,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.hr.dashboard'))
        ->assertOk()
        ->assertInertia(function (Assert $page) use ($staying, $gone) {
            $ids = collect($page->toArray()['props']['staffOptions'])->pluck('id');

            expect($ids)->toContain($staying->id)
                ->and($ids)->not->toContain($gone->id);
        });
});

/*
|--------------------------------------------------------------------------
| The Needs Attention tiles land somewhere useful
|--------------------------------------------------------------------------
|
| A count with nothing behind it is a riddle. Each tile links to a list
| already narrowed to the staff it counted, and these check the two agree.
*/

test('the staff list narrows to the staff awaiting a declaration', function () {
    $admin = User::factory()->withModules(['hr'])->create();
    $waiting = Employee::factory()->create([
        'declaration_required' => true,
        'file_submitted_at' => null,
    ]);
    Employee::factory()->create([
        'declaration_required' => true,
        'file_submitted_at' => now(),
    ]);
    Employee::factory()->create(['declaration_required' => false]);

    $this->actingAs($admin)
        ->get(route('admin.staff.index', ['filter' => 'awaiting-declaration']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filter', 'awaiting-declaration')
            ->has('staff', 1)
            ->where('staff.0.id', $waiting->id)
            ->where('staff.0.awaiting_declaration', true)
        );
});

test('the staff list narrows to accounts that never signed in', function () {
    $admin = User::factory()->withModules(['hr'])->create();
    $never = Employee::factory()->for(User::factory()->staff()->create(['onboarded_at' => null]))->create();
    Employee::factory()->for(User::factory()->staff()->create(['onboarded_at' => now()]))->create();

    $this->actingAs($admin)
        ->get(route('admin.staff.index', ['filter' => 'not-onboarded']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('staff', 1)
            ->where('staff.0.id', $never->id)
        );
});

test('an unrecognised filter shows the whole list rather than nobody', function () {
    $admin = User::factory()->withModules(['hr'])->create();
    Employee::factory()->count(2)->create();

    $this->actingAs($admin)
        ->get(route('admin.staff.index', ['filter' => 'nonsense']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filter', null)
            ->has('staff', 2)
        );
});

test('the job descriptions list narrows to the staff missing one', function () {
    $admin = User::factory()->withModules(['hr'])->create();
    $missing = Employee::factory()->create([
        'job_description' => null,
        'job_description_path' => null,
    ]);
    Employee::factory()->create(['job_description' => 'Answers the phones.']);

    $this->actingAs($admin)
        ->get(route('admin.job-descriptions.index', ['missing' => 1]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.missing', true)
            ->has('employees.data', 1)
            ->where('employees.data.0.id', $missing->id)
        );
});

test('the dashboard count and the list it opens agree', function () {
    $admin = User::factory()->withModules(['hr'])->create();
    Employee::factory()->count(2)->create([
        'job_description' => null,
        'job_description_path' => null,
    ]);
    Employee::factory()->create(['job_description' => 'Answers the phones.']);

    $counted = null;

    $this->actingAs($admin)->get(route('admin.hr.dashboard'))
        ->assertInertia(function (Assert $page) use (&$counted) {
            $counted = $page->toArray()['props']['attention']['missingJobDescription'];
        });

    $this->actingAs($admin)
        ->get(route('admin.job-descriptions.index', ['missing' => 1]))
        ->assertInertia(fn (Assert $page) => $page->has('employees.data', $counted));
});
