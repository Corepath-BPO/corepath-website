<?php

use App\Enums\AssetType;
use App\Enums\LeaveStatus;
use App\Enums\RequestItemKind;
use App\Models\AssetRequest;
use App\Models\AssetRequestItem;
use App\Models\Award;
use App\Models\Employee;
use App\Models\LeaveMonetization;
use App\Models\LeaveRequest;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('an admin can view a staff member detail page', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create();

    $this->actingAs($admin)
        ->get(route('admin.staff.show', $employee))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/staff/Show')
            ->where('staff.id', $employee->id)
            ->has('recentAttendance')
            ->has('leaveRequests'),
        );
});

test('the detail page carries awards, asset requests, and leave cash-outs', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create();

    $older = Award::factory()->create([
        'employee_id' => $employee->id,
        'awarded_on' => '2025-01-01',
    ]);
    $newer = Award::factory()->internal()->create([
        'employee_id' => $employee->id,
        'awarded_on' => '2026-03-01',
    ]);

    $assetRequest = AssetRequest::factory()->rejected()->create(['employee_id' => $employee->id]);
    AssetRequestItem::factory()->create([
        'asset_request_id' => $assetRequest->id,
        'kind' => RequestItemKind::Asset,
        'asset_type' => AssetType::Laptop,
    ]);

    $cashOut = LeaveMonetization::factory()->create([
        'user_id' => $employee->user_id,
        'days' => 3,
        'status' => LeaveStatus::Approved,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.staff.show', $employee))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            // Internal-only recognitions are included: HR is looking at the
            // person, not at the public wall.
            ->has('awards', 2)
            ->where('awards.0.id', $newer->id)
            ->where('awards.0.status_label', 'Internal only')
            ->where('awards.1.id', $older->id)
            ->has('assetRequests', 1)
            ->where('assetRequests.0.id', $assetRequest->id)
            ->where('assetRequests.0.summary', AssetType::Laptop->label())
            ->where('assetRequests.0.status_label', 'Rejected')
            ->has('leaveMonetizations', 1)
            ->where('leaveMonetizations.0.id', $cashOut->id)
            ->where('leaveMonetizations.0.days', 3),
        );
});

test('an award given to somebody else does not appear on this employee', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create();

    Award::factory()->create(['employee_id' => Employee::factory()->create()->id]);

    $this->actingAs($admin)
        ->get(route('admin.staff.show', $employee))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('awards', 0));
});

test('the attendance and leave lists open on a short window and grow on request', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create();

    TimeEntry::factory()->count(14)->sequence(
        fn ($sequence) => ['work_date' => now()->subDays($sequence->index)->toDateString()],
    )->create(['user_id' => $employee->user_id]);

    LeaveRequest::factory()->count(13)->create(['user_id' => $employee->user_id]);

    $this->actingAs($admin)
        ->get(route('admin.staff.show', $employee))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('recentAttendance', 10)
            ->where('attendanceTotal', 14)
            ->has('leaveRequests', 10)
            ->where('leaveRequestsTotal', 13),
        );

    $this->actingAs($admin)
        ->get(route('admin.staff.show', ['employee' => $employee, 'attendance' => 30, 'leaves' => 30]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('recentAttendance', 14)
            ->has('leaveRequests', 13),
        );
});

test('the history window is clamped at both ends', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create();

    TimeEntry::factory()->count(12)->sequence(
        fn ($sequence) => ['work_date' => now()->subDays($sequence->index)->toDateString()],
    )->create(['user_id' => $employee->user_id]);

    // A window below the floor still returns the opening ten rather than an
    // empty list, and one above the ceiling is capped rather than obeyed --
    // the query string is the only thing choosing how much history to load.
    $this->actingAs($admin)
        ->get(route('admin.staff.show', ['employee' => $employee, 'attendance' => 0]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('recentAttendance', 10));

    $this->actingAs($admin)
        ->get(route('admin.staff.show', ['employee' => $employee, 'attendance' => 'all']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('recentAttendance', 10));

    $this->actingAs($admin)
        ->get(route('admin.staff.show', ['employee' => $employee, 'attendance' => 99999]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('recentAttendance', 12));
});

test('staff cannot view the staff detail page', function () {
    $staff = User::factory()->staff()->create();
    $employee = Employee::factory()->create();

    $this->actingAs($staff)
        ->get(route('admin.staff.show', $employee))
        ->assertForbidden();
});

test('a staff member can upload a photo during onboarding', function () {
    Storage::fake('public');

    $staff = User::factory()->notOnboarded()->create(['must_change_password' => false]);
    $staff->employee()->create([]);

    $this->actingAs($staff)
        ->post(route('onboarding.profile'), [
            'photo' => UploadedFile::fake()->image('me.jpg'),
            'phone' => '0917-222-3333',
        ])
        ->assertRedirect(route('dashboard'));

    $staff->refresh();
    expect($staff->photo_path)->not->toBeNull()
        ->and($staff->avatar)->toBe($staff->photo_path);

    Storage::disk('public')->assertExists(
        str_replace('/storage/', '', $staff->photo_path),
    );
});

test('the attendance tab narrows to a date range and carries what the editor needs', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create();

    foreach (['2026-10-01', '2026-10-07', '2026-10-12'] as $day) {
        TimeEntry::factory()->create([
            'user_id' => $employee->user_id,
            'work_date' => $day,
            'clock_in_at' => "{$day} 21:00:00",
            'meal_break_start_at' => null,
            'meal_break_end_at' => null,
            'clock_out_at' => null,
        ]);
    }

    TimeEntry::query()->whereDate('work_date', '2026-10-07')->update([
        'meal_break_start_at' => '2026-10-08 01:00:00',
        'meal_break_end_at' => '2026-10-08 02:00:00',
        'clock_out_at' => '2026-10-08 06:00:00',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.staff.show', [$employee, 'attendance_from' => '2026-10-05', 'attendance_to' => '2026-10-10']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('recentAttendance', 1)
            ->where('attendanceTotal', 1)
            ->where('attendanceRange', ['from' => '2026-10-05', 'to' => '2026-10-10'])
            ->where('recentAttendance.0.meal_break_start_at', '1:00 AM')
            ->where('recentAttendance.0.meal_break_end_at', '2:00 AM')
            ->where('recentAttendance.0.end_date', '2026-10-08')
            ->where('recentAttendance.0.clock_out_date', '2026-10-08')
            ->where('recentAttendance.0.clock_out_time', '06:00'),
        );
});
