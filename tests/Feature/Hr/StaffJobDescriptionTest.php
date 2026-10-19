<?php

use App\Models\Employee;
use App\Models\Position;
use App\Models\User;

it('lets an admin save a staff job description as sections', function (): void {
    $employee = Employee::factory()->create();
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->put(route('admin.staff.job-description', $employee), [
            'job_description' => [
                ['title' => 'Overview', 'body' => '<p>Handles <strong>accounts</strong></p>'],
                ['title' => 'Duties', 'body' => '<ul><li>Reporting</li></ul>'],
            ],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $saved = $employee->fresh()->job_description;

    expect($saved)->toHaveCount(2)
        ->and($saved[0]['title'])->toBe('Overview')
        ->and($saved[0]['body'])->toBe('<p>Handles <strong>accounts</strong></p>')
        ->and($saved[1]['title'])->toBe('Duties');
});

it('strips scripts from a section body', function (): void {
    $employee = Employee::factory()->create();
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->put(route('admin.staff.job-description', $employee), [
            'job_description' => [
                ['title' => 'X', 'body' => '<p onclick="x()">Safe</p><script>alert(1)</script>'],
            ],
        ])
        ->assertRedirect();

    $body = $employee->fresh()->job_description[0]['body'];

    expect($body)->toContain('Safe')
        ->and($body)->not->toContain('<script')
        ->and($body)->not->toContain('onclick');
});

it('stores an all-blank section list as null', function (): void {
    $employee = Employee::factory()->create([
        'job_description' => [['title' => 'Old', 'body' => '<p>x</p>']],
    ]);
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->put(route('admin.staff.job-description', $employee), [
            'job_description' => [['title' => '', 'body' => '<p></p>']],
        ])
        ->assertRedirect();

    expect($employee->fresh()->job_description)->toBeNull();
});

it('requires a title on a section that has content', function (): void {
    $employee = Employee::factory()->create();
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->put(route('admin.staff.job-description', $employee), [
            'job_description' => [['title' => '', 'body' => '<p>Body without a title</p>']],
        ])
        ->assertSessionHasErrors('job_description.0.title');
});

it('forbids a non-admin from updating a job description', function (): void {
    $employee = Employee::factory()->create();
    $stranger = User::factory()->staff()->create();

    $this->actingAs($stranger)
        ->put(route('admin.staff.job-description', $employee), [
            'job_description' => [['title' => 'X', 'body' => '<p>Hack</p>']],
        ])
        ->assertForbidden();
});

it('copies the position job description template into the staff record', function (): void {
    $template = [
        ['title' => 'Overview', 'body' => '<p>Base role</p>'],
        ['title' => 'KPIs', 'body' => '<ul><li>Uptime</li></ul>'],
    ];
    $position = Position::factory()->create(['job_description' => $template]);
    $employee = Employee::factory()->create(['position_id' => $position->id]);
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->post(route('admin.staff.job-description.copy', $employee))
        ->assertRedirect();

    // Section order matters and is asserted; key order within a section does
    // not, and MySQL's JSON type normalises it on the way back out.
    $copied = $employee->fresh()->job_description;

    expect($copied)->toHaveCount(count($template));

    foreach ($template as $i => $section) {
        expect($copied[$i]['title'])->toBe($section['title'])
            ->and($copied[$i]['body'])->toBe($section['body']);
    }
});

it('404s when copying from a position with no template', function (): void {
    $position = Position::factory()->create(['job_description' => null]);
    $employee = Employee::factory()->create(['position_id' => $position->id]);
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->post(route('admin.staff.job-description.copy', $employee))
        ->assertNotFound();
});

it('exposes the job description and copy availability on the staff page', function (): void {
    $position = Position::factory()->create([
        'job_description' => [['title' => 'Overview', 'body' => '<p>x</p>']],
    ]);
    $employee = Employee::factory()->create([
        'position_id' => $position->id,
        'job_description' => [['title' => 'Role', 'body' => '<p>y</p>']],
    ]);
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->get(route('admin.staff.show', $employee))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('staff.position_has_job_description', true)
            ->where('staff.job_description.0.title', 'Role')
        );
});

it('keeps the employee\'s own sections where the position template is blank', function (): void {
    $position = Position::factory()->create([
        'job_description' => [
            ['title' => 'Overview', 'body' => '<p>Template overview</p>'],
            ['title' => 'Duties & Responsibilities', 'body' => '<p></p>'],
            ['title' => 'Minimum Qualifications', 'body' => ''],
        ],
    ]);
    $employee = Employee::factory()->create([
        'position_id' => $position->id,
        'job_description' => [
            ['title' => 'Overview', 'body' => '<p>Her overview</p>'],
            ['title' => 'Duties & Responsibilities', 'body' => '<p>Her duties</p>'],
            ['title' => 'Minimum Qualifications', 'body' => '<p>Her qualifications</p>'],
        ],
    ]);
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->post(route('admin.staff.job-description.copy', $employee))
        ->assertRedirect();

    $bodies = collect($employee->fresh()->job_description)->pluck('body', 'title');

    expect($bodies['Overview'])->toBe('<p>Template overview</p>')
        ->and($bodies['Duties & Responsibilities'])->toBe('<p>Her duties</p>')
        ->and($bodies['Minimum Qualifications'])->toBe('<p>Her qualifications</p>');
});

it('treats a position template with only blank sections as no template', function (): void {
    $position = Position::factory()->create([
        'job_description' => [
            ['title' => 'Overview', 'body' => '<p></p>'],
            ['title' => 'Duties & Responsibilities', 'body' => ''],
        ],
    ]);
    $employee = Employee::factory()->create([
        'position_id' => $position->id,
        'job_description' => [['title' => 'Overview', 'body' => '<p>Her overview</p>']],
    ]);
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->post(route('admin.staff.job-description.copy', $employee))
        ->assertNotFound();

    expect($employee->fresh()->job_description[0]['body'])->toBe('<p>Her overview</p>');

    $this->actingAs($admin)
        ->get(route('admin.job-descriptions.edit', $employee))
        ->assertInertia(fn ($page) => $page->where('employee.position_has_job_description', false));
});
