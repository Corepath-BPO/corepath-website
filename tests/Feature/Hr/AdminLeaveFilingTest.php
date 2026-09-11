<?php

use App\Enums\EmploymentStatus;
use App\Enums\LeaveStatus;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('an admin can file a leave request for a staff member', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.leave-requests.store'), [
            'user_id' => $employee->user_id,
            'leave_type' => 'vacation',
            'start_date' => '2026-08-01',
            'end_date' => '2026-08-02',
            'reason' => 'Filed by HR on behalf of staff.',
        ])
        ->assertRedirect(route('admin.leave-requests.index'));

    $leave = LeaveRequest::where('user_id', $employee->user_id)->firstOrFail();
    expect($leave->days)->toBe(2.0)
        ->and($leave->status)->toBe(LeaveStatus::Pending);
});

test('an admin can file a leave request for themselves', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.leave-requests.store'), [
            'user_id' => $admin->id,
            'leave_type' => 'sick',
            'start_date' => '2026-08-05',
            'end_date' => '2026-08-05',
            'reason' => 'Not feeling well.',
        ])
        ->assertRedirect(route('admin.leave-requests.index'));

    expect(LeaveRequest::where('user_id', $admin->id)->count())->toBe(1);
});

test('the admin leave form does not offer staff who have left', function () {
    $admin = User::factory()->admin()->create();

    $staying = User::factory()->staff()->create();
    Employee::factory()->for($staying)->create();

    $gone = User::factory()->staff()->create();
    Employee::factory()->for($gone)->create([
        'employment_status' => EmploymentStatus::EndOfContract,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.leave-requests.index'))
        ->assertOk()
        ->assertInertia(function (Assert $page) use ($staying, $gone) {
            $ids = collect($page->toArray()['props']['staffOptions'])->pluck('id');

            expect($ids)->toContain($staying->id)
                ->and($ids)->not->toContain($gone->id);
        });
});

test('staff cannot file leave through the admin endpoint', function () {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)
        ->post(route('admin.leave-requests.store'), [
            'user_id' => $staff->id,
            'leave_type' => 'vacation',
            'start_date' => '2026-08-01',
            'end_date' => '2026-08-01',
            'reason' => 'x',
        ])
        ->assertForbidden();
});
