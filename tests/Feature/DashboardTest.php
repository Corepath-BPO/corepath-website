<?php

use App\Enums\ApplicationStatus;
use App\Enums\Module;
use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;

uses(RefreshDatabase::class);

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
