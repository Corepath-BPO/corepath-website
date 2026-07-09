<?php

use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

uses(RefreshDatabase::class);

beforeEach(fn () => withoutInertiaPageCheck());

test('non-admins cannot access posting management', function () {
    $user = User::factory()->create(['is_admin' => false]);

    $this->actingAs($user)->get(route('admin.careers.index'))->assertForbidden();
});

test('admin can create a posting and the body html is sanitized', function () {
    Storage::fake('public');
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)->post(route('admin.careers.store'), [
        'title' => 'Senior Agent',
        'department_id' => null,
        'location' => 'Remote',
        'employment_type' => 'Full-time',
        'description' => '<p>Great role</p><script>alert(1)</script><strong>Apply</strong>',
        'is_published' => true,
        'closes_at' => null,
        'banner' => UploadedFile::fake()->image('banner.jpg'),
    ])->assertRedirect(route('admin.careers.index'));

    $posting = JobPosting::query()->first();
    expect($posting->title)->toBe('Senior Agent')
        ->and($posting->description)->not->toContain('<script>')
        ->and($posting->description)->toContain('<strong>')
        ->and($posting->created_by)->toBe($admin->id)
        ->and($posting->slug)->toBe('senior-agent')
        ->and($posting->banner_path)->toStartWith('/storage/job-banners/');

    Storage::disk('public')->assertExists(str_replace('/storage/', '', $posting->banner_path));
});

test('admin can update and delete a posting', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $posting = JobPosting::factory()->create(['created_by' => $admin->id]);

    $this->actingAs($admin)->put(route('admin.careers.update', $posting), [
        'title' => 'Updated Title',
        'department_id' => null,
        'location' => 'Manila',
        'employment_type' => 'Part-time',
        'description' => '<p>Updated</p>',
        'is_published' => false,
        'closes_at' => null,
    ])->assertRedirect(route('admin.careers.index'));

    expect($posting->fresh()->title)->toBe('Updated Title');

    $this->actingAs($admin)->delete(route('admin.careers.destroy', $posting))
        ->assertRedirect(route('admin.careers.index'));

    expect(JobPosting::query()->count())->toBe(0);
});

test('deleting a posting removes its applications resume files', function () {
    Storage::fake('local');
    $admin = User::factory()->create(['is_admin' => true]);
    $posting = JobPosting::factory()->create(['created_by' => $admin->id]);
    Storage::disk('local')->put('resumes/x.pdf', '%PDF fake');
    $application = JobApplication::factory()->create([
        'job_posting_id' => $posting->id,
        'resume_path' => 'resumes/x.pdf',
    ]);

    $this->actingAs($admin)->delete(route('admin.careers.destroy', $posting))->assertRedirect();

    expect(JobApplication::query()->find($application->id))->toBeNull();
    Storage::disk('local')->assertMissing('resumes/x.pdf');
});

test('index exposes postings with application counts', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    JobPosting::factory()->has(JobApplication::factory()->count(2), 'applications')
        ->create(['created_by' => $admin->id, 'title' => 'Counted']);

    $this->actingAs($admin)->get(route('admin.careers.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/careers/Index')
            ->where('postings.0.title', 'Counted')
            ->where('postings.0.applications_count', 2)
        );
});
