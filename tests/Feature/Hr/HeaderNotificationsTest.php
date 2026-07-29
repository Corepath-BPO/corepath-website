<?php

use App\Models\Issuance;
use App\Models\LeaveRequest;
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

    $this->actingAs($staff)
        ->get(route('leaves.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('hrApprovals.leaves', 0)
            ->where('hrApprovals.changeRequests', 0)
            ->where('hrApprovals.monetizations', 0),
        );
});
