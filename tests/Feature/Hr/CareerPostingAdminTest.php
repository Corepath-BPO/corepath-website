<?php

use App\Enums\ApplicationStatus;
use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Models\PageView;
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

test('the posting page lists its applications with a status breakdown', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $posting = JobPosting::factory()->create(['title' => 'Construction Estimator']);
    JobApplication::factory()->create(['job_posting_id' => $posting->id, 'status' => ApplicationStatus::New]);
    JobApplication::factory()->create(['job_posting_id' => $posting->id, 'status' => ApplicationStatus::Shortlisted]);
    // Belongs to a different posting, so it must not appear here.
    JobApplication::factory()->create(['full_name' => 'Someone Else']);

    $this->actingAs($admin)
        ->get(route('admin.careers.show', $posting))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/careers/Show')
            ->where('posting.title', 'Construction Estimator')
            ->has('applications', 2)
            ->where('statusCounts.new', 1)
            ->where('statusCounts.shortlisted', 1)
        );
});

test('the posting page reports public traffic', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $posting = JobPosting::factory()->create();
    JobApplication::factory()->create(['job_posting_id' => $posting->id]);

    // Two views from one visitor, plus one on the apply wizard.
    PageView::factory()->count(2)->create(['path' => '/careers/'.$posting->slug, 'ip_hash' => 'same-visitor']);
    PageView::factory()->create(['path' => '/careers/'.$posting->slug.'/apply']);
    // Another posting's traffic must not be counted against this one.
    PageView::factory()->create(['path' => '/careers/some-other-role']);

    $this->actingAs($admin)
        ->get(route('admin.careers.show', $posting))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('analytics.views', 2)
            ->where('analytics.visitors', 1)
            ->where('analytics.apply_views', 1)
            // 50, not 50.0: a whole-number float serializes without a decimal.
            ->where('analytics.conversion', 50)
        );
});

test('conversion is null rather than zero when nobody has visited', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $posting = JobPosting::factory()->create();

    // 0% would imply people looked and did not apply; nobody looked at all.
    $this->actingAs($admin)
        ->get(route('admin.careers.show', $posting))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('analytics.views', 0)
            ->where('analytics.conversion', null)
        );
});

test('a non-admin cannot open the posting page', function () {
    $user = User::factory()->create(['is_admin' => false]);
    $posting = JobPosting::factory()->create();

    $this->actingAs($user)->get(route('admin.careers.show', $posting))->assertForbidden();
});
