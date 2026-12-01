<?php

use App\Enums\ApplicationStatus;
use App\Models\Issuance;
use App\Models\JobApplication;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('pending approval counts are shared with the header bell on every page', function () {
    $admin = User::factory()->admin()->create();
    LeaveRequest::factory()->count(3)->create();
    LeaveRequest::factory()->approved()->create();

    $this->actingAs($admin)
        ->get(route('leaves.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('hrApprovals.leaves', 3)
            ->where('hrApprovals.changeRequests', 0)
            ->where('hrApprovals.monetizations', 0),
        );
});

test('pending overtime is counted for HR, and decided overtime is not', function () {
    $admin = User::factory()->admin()->create();
    OvertimeRequest::factory()->create(['work_date' => '2026-10-20']);
    OvertimeRequest::factory()->create(['work_date' => '2026-11-03']);
    OvertimeRequest::factory()->approved()->create(['work_date' => '2026-09-01']);
    OvertimeRequest::factory()->rejected()->create(['work_date' => '2026-09-02']);

    $this->actingAs($admin)
        ->get(route('leaves.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('hrApprovals.overtime', 2)
            // The bell links the admin list from here, so last month's
            // pending request is on screen rather than only counted.
            ->where('hrApprovals.overtimeSince', '2026-10-20'),
        );
});

test('a staff member sees their own pending agreements in the header bell', function () {
    $staff = User::factory()->staff()->create();
    $employee = $staff->employee()->create([]);
    Issuance::factory()->count(2)->create(['employee_id' => $employee->id]);

    $this->actingAs($staff)
        ->get(route('leaves.index'))
        ->assertInertia(fn (Assert $page) => $page->where('pendingAgreements', 2));
});

test('staff without HR access see no approval counts', function () {
    $staff = User::factory()->staff()->create();
    $staff->employee()->create([]);
    LeaveRequest::factory()->count(3)->create();
    OvertimeRequest::factory()->create();

    $this->actingAs($staff)
        ->get(route('leaves.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('hrApprovals.overtime', 0)
            ->where('hrApprovals.leaves', 0)
            ->where('hrApprovals.changeRequests', 0)
            ->where('hrApprovals.monetizations', 0),
        );
});

test('untriaged applications are counted for the header bell', function () {
    $admin = User::factory()->admin()->create();
    JobApplication::factory()->count(2)->create(['status' => ApplicationStatus::New]);
    // Already picked up by someone, so it is no longer waiting to be noticed.
    JobApplication::factory()->create(['status' => ApplicationStatus::Reviewing]);

    $this->actingAs($admin)
        ->get(route('leaves.index'))
        ->assertInertia(fn (Assert $page) => $page->where('newApplications', 2));
});

test('applications are only counted for users with Recruitment access', function () {
    // /admin/applications belongs to Recruitment, so anyone else would only get
    // a 403 from the link the bell offers.
    $hrOnly = User::factory()->create(['is_admin' => true, 'module_access' => ['hr']]);
    JobApplication::factory()->count(2)->create(['status' => ApplicationStatus::New]);

    $this->actingAs($hrOnly)
        ->get(route('leaves.index'))
        ->assertInertia(fn (Assert $page) => $page->where('newApplications', 0));
});

test('staff see no application count', function () {
    $staff = User::factory()->staff()->create();
    $staff->employee()->create([]);
    JobApplication::factory()->create(['status' => ApplicationStatus::New]);

    $this->actingAs($staff)
        ->get(route('leaves.index'))
        ->assertInertia(fn (Assert $page) => $page->where('newApplications', 0));
});
