<?php

use App\Enums\ApplicationStatus;
use App\Enums\EmploymentStatus;
use App\Enums\Module;
use App\Models\Employee;
use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia;

uses(RefreshDatabase::class);

afterEach(fn () => Carbon::setTestNow());

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('admin users can visit the dashboard', function () {
    $user = User::factory()->create([
        'is_admin' => true,
    ]);
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('the dashboard is the personal workspace for staff and admins alike', function (bool $isAdmin) {
    $user = User::factory()->create(['is_admin' => $isAdmin]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('staff/Dashboard')
            ->where('activeWorkspace', 'personal')
        );
})->with([
    'admin' => true,
    'staff' => false,
]);

test('each module dashboard renders its own page and reports its workspace', function (string $module, string $component) {
    $admin = User::factory()->create([
        'is_admin' => true,
        'module_access' => Module::values(),
    ]);

    $this->actingAs($admin)
        ->get(route("admin.{$module}.dashboard"))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component($component)
            ->where('activeWorkspace', $module)
            ->etc()
        );
})->with([
    ['hr', 'admin/dashboards/Hr'],
    ['recruitment', 'admin/dashboards/Recruitment'],
    ['inventory', 'admin/dashboards/Inventory'],
    ['company', 'admin/dashboards/Company'],
]);

test('module dashboards are blocked for admins without that module', function () {
    $admin = User::factory()->create([
        'is_admin' => true,
        'module_access' => [Module::Hr->value],
    ]);

    $this->actingAs($admin)->get(route('admin.hr.dashboard'))->assertOk();
    $this->actingAs($admin)->get(route('admin.recruitment.dashboard'))->assertForbidden();
    $this->actingAs($admin)->get(route('admin.inventory.dashboard'))->assertForbidden();
    $this->actingAs($admin)->get(route('admin.company.dashboard'))->assertForbidden();
});

test('staff cannot reach module dashboards', function () {
    $staff = User::factory()->create(['is_admin' => false]);

    $this->actingAs($staff)->get(route('admin.hr.dashboard'))->assertForbidden();
});

test('the recruitment dashboard includes the hiring pipeline summary', function () {
    $admin = User::factory()->create([
        'is_admin' => true,
        'module_access' => Module::values(),
    ]);

    $posting = JobPosting::factory()->create();
    JobPosting::factory()->draft()->create();

    JobApplication::factory()->for($posting, 'jobPosting')->create([
        'status' => ApplicationStatus::New,
        'fit_score' => 82,
    ]);
    JobApplication::factory()->for($posting, 'jobPosting')->create([
        'status' => ApplicationStatus::Shortlisted,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.recruitment.dashboard'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('recruitment.openPostings', 1)
            ->where('recruitment.totalPostings', 2)
            ->where('recruitment.totalApplications', 2)
            ->where('recruitment.newApplications', 1)
            ->where('recruitment.shortlisted', 1)
            ->has('recruitment.recentApplications', 2)
            ->etc()
        );
});

/**
 * The greeting is the celebrant's alone: it is read off their own record and
 * rendered on the one page nobody else can open.
 */
test('someone is greeted on their birthday', function () {
    Carbon::setTestNow('2026-09-14');

    $user = User::factory()->staff()->create();
    Employee::factory()->create([
        'user_id' => $user->id,
        'birthdate' => '1994-09-14',
        'hire_date' => '2024-02-01',
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('celebration.birthday', true)
            ->where('celebration.anniversaryYears', null)
            ->etc()
        );
});

test('someone is greeted on their work anniversary with the years they have served', function () {
    Carbon::setTestNow('2026-09-14');

    $user = User::factory()->staff()->create();
    Employee::factory()->create([
        'user_id' => $user->id,
        'birthdate' => '1994-03-02',
        'hire_date' => '2023-09-14',
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('celebration.birthday', false)
            ->where('celebration.anniversaryYears', 3)
            ->etc()
        );
});

test('being hired on your birthday is two celebrations, not one', function () {
    Carbon::setTestNow('2026-09-14');

    $user = User::factory()->staff()->create();
    Employee::factory()->create([
        'user_id' => $user->id,
        'birthdate' => '1994-09-14',
        'hire_date' => '2025-09-14',
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('celebration.birthday', true)
            ->where('celebration.anniversaryYears', 1)
            ->etc()
        );
});

test('the first day at work is not an anniversary', function () {
    Carbon::setTestNow('2026-09-14');

    $user = User::factory()->staff()->create();
    Employee::factory()->create([
        'user_id' => $user->id,
        'birthdate' => '1994-03-02',
        'hire_date' => '2026-09-14',
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('celebration', null)
            ->etc()
        );
});

test('a 29 February birthday is greeted on the 28th in a year that has no 29th', function () {
    Carbon::setTestNow('2027-02-28'); // not a leap year

    $user = User::factory()->staff()->create();
    Employee::factory()->create([
        'user_id' => $user->id,
        'birthdate' => '1996-02-29',
        'hire_date' => '2024-06-01',
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('celebration.birthday', true)
            ->etc()
        );

    // In a leap year the 28th is just the 28th: the real date is tomorrow.
    Carbon::setTestNow('2028-02-28');

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('celebration', null)
            ->etc()
        );
});

test('nobody is greeted on an ordinary day', function () {
    Carbon::setTestNow('2026-09-14');

    $user = User::factory()->staff()->create();
    Employee::factory()->create([
        'user_id' => $user->id,
        'birthdate' => '1994-03-02',
        'hire_date' => '2024-02-01',
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('celebration', null)
            ->etc()
        );
});

test('somebody who has left is not greeted on their old anniversary', function () {
    Carbon::setTestNow('2026-09-14');

    $user = User::factory()->staff()->create();
    Employee::factory()->create([
        'user_id' => $user->id,
        'birthdate' => '1994-09-14',
        'hire_date' => '2023-09-14',
        'employment_status' => EmploymentStatus::Resigned,
        'separated_on' => '2026-06-30',
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('celebration', null)
            ->etc()
        );
});

test('an account with no employee record is not greeted', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('celebration', null)
            ->etc()
        );
});
