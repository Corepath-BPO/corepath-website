<?php

use App\Models\JobPosting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

// The public/Careers Vue pages are built in a later task; assert the
// server-side Inertia response without requiring the compiled page files.
beforeEach(fn () => withoutInertiaPageCheck());

test('careers index lists only open postings', function () {
    $open = JobPosting::factory()->create(['title' => 'Open Role']);
    JobPosting::factory()->draft()->create(['title' => 'Draft Role']);
    JobPosting::factory()->closed()->create(['title' => 'Closed Role']);

    $this->get(route('careers.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/Careers/Index')
            ->has('jobs', 1)
            ->where('jobs.0.title', 'Open Role')
            ->where('jobs.0.slug', $open->slug)
        );
});

test('careers show renders an open posting', function () {
    $posting = JobPosting::factory()->create(['title' => 'Support Agent']);

    $this->get(route('careers.show', $posting))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/Careers/Show')
            ->where('job.title', 'Support Agent')
        );
});

test('careers show 404s for a draft posting', function () {
    $posting = JobPosting::factory()->draft()->create();

    $this->get(route('careers.show', $posting))->assertNotFound();
});

test('a posting closing today is listed and viewable', function () {
    $posting = JobPosting::factory()->create([
        'title' => 'Closes Today Role',
        'closes_at' => now()->toDateString(),
    ]);

    $this->get(route('careers.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/Careers/Index')
            ->has('jobs', 1)
            ->where('jobs.0.slug', $posting->slug)
        );

    $this->get(route('careers.show', $posting))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/Careers/Show')
            ->where('job.title', 'Closes Today Role')
        );
});

test('careers show 404s for a posting that closed yesterday', function () {
    $posting = JobPosting::factory()->closed()->create();

    $this->get(route('careers.show', $posting))->assertNotFound();
});
