<?php

use App\Models\Employee;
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
