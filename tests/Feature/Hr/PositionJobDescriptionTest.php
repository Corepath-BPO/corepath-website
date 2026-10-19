<?php

use App\Models\JobDescriptionFile;
use App\Models\Position;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('renders the position job description page', function (): void {
    $position = Position::factory()->create([
        'job_description' => [['title' => 'Overview', 'body' => '<p>Role</p>']],
    ]);
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->get(route('admin.positions.job-description.edit', $position))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/positions/JobDescription')
            ->where('position.title', $position->title)
            ->where('jobDescription.0.title', 'Overview')
        );
});

it('lets an admin save a position job description template', function (): void {
    $position = Position::factory()->create();
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->put(route('admin.positions.job-description.update', $position), [
            'job_description' => [
                ['title' => 'Duties', 'body' => '<ul><li>Build apps</li></ul>'],
            ],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    // Canonicalising, not identical: MySQL's JSON type normalises object key
    // order, so a round-trip returns the same pairs in a different order.
    expect($position->fresh()->job_description)->toEqualCanonicalizing([
        ['title' => 'Duties', 'body' => '<ul><li>Build apps</li></ul>'],
    ]);
});

it('forbids a non-admin from editing a position job description', function (): void {
    $position = Position::factory()->create();
    $stranger = User::factory()->staff()->create();

    $this->actingAs($stranger)
        ->put(route('admin.positions.job-description.update', $position), [
            'job_description' => [['title' => 'X', 'body' => '<p>y</p>']],
        ])
        ->assertForbidden();
});

it('lets an admin file several documents with the position template', function (): void {
    Storage::fake('local');
    $position = Position::factory()->create();
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->post(route('admin.positions.job-description.files.store', $position), [
            'files' => [
                UploadedFile::fake()->create('signed-jd.pdf', 40, 'application/pdf'),
                UploadedFile::fake()->create('listing-sop.pdf', 40, 'application/pdf'),
            ],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->actingAs($admin)
        ->get(route('admin.positions.job-description.edit', $position))
        ->assertInertia(fn ($page) => $page
            ->has('files', 2)
            ->where('files.0.name', 'signed-jd.pdf')
            ->where('files.1.name', 'listing-sop.pdf')
        );
});

/**
 * No foreign key reaches a polymorphic owner, so nothing else would clear
 * these up.
 */
it('deletes the position\'s documents along with the position', function (): void {
    Storage::fake('local');
    $position = Position::factory()->create();
    $file = JobDescriptionFile::factory()->forPosition($position)->create();
    Storage::disk('local')->put($file->file_path, 'x');
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->delete(route('admin.positions.destroy', $position))
        ->assertRedirect();

    expect($file->fresh())->toBeNull();
    Storage::disk('local')->assertMissing($file->file_path);
});
