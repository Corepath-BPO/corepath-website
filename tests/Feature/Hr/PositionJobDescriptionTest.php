<?php

use App\Models\Position;
use App\Models\User;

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

    expect($position->fresh()->job_description)->toBe([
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
