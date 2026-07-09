<?php

use App\Enums\ApplicationStatus;
use App\Models\JobApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

uses(RefreshDatabase::class);

beforeEach(fn () => withoutInertiaPageCheck());

test('non-admin cannot view applications', function () {
    $user = User::factory()->create(['is_admin' => false]);
    $this->actingAs($user)->get(route('admin.applications.index'))->assertForbidden();
});

test('admin can list and filter applications by status', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    JobApplication::factory()->create(['full_name' => 'New Guy', 'status' => ApplicationStatus::New]);
    JobApplication::factory()->create(['full_name' => 'Shortlisted Gal', 'status' => ApplicationStatus::Shortlisted]);

    $this->actingAs($admin)
        ->get(route('admin.applications.index', ['status' => 'shortlisted']))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/applications/Index')
            ->has('applications', 1)
            ->where('applications.0.full_name', 'Shortlisted Gal')
        );
});

test('admin can update status', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $application = JobApplication::factory()->create(['status' => ApplicationStatus::New]);

    $this->actingAs($admin)
        ->put(route('admin.applications.update', $application), ['status' => 'reviewing'])
        ->assertRedirect();

    expect($application->fresh()->status)->toBe(ApplicationStatus::Reviewing);
});

test('admin can add a note authored by them', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $application = JobApplication::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.applications.notes.store', $application), ['body' => 'Strong candidate'])
        ->assertRedirect();

    $note = $application->notes()->first();
    expect($note->body)->toBe('Strong candidate')
        ->and($note->user_id)->toBe($admin->id);
});

test('admin can view a resume inline but non-admin cannot', function () {
    Storage::fake('local');
    $admin = User::factory()->create(['is_admin' => true]);
    Storage::disk('local')->put('resumes/test.pdf', '%PDF-1.4 fake');
    $application = JobApplication::factory()->create(['resume_path' => 'resumes/test.pdf']);

    $this->actingAs($admin)
        ->get(route('admin.applications.resume', $application))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    $user = User::factory()->create(['is_admin' => false]);
    $this->actingAs($user)
        ->get(route('admin.applications.resume', $application))
        ->assertForbidden();
});
