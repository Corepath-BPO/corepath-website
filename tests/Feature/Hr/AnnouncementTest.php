<?php

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('an admin can post, update and delete an announcement', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.announcements.store'), [
            'title' => 'Town Hall',
            'body' => 'Join us Friday.',
            'is_pinned' => true,
            'is_published' => true,
        ])
        ->assertRedirect(route('admin.announcements.index'));

    $announcement = Announcement::firstWhere('title', 'Town Hall');
    expect($announcement)->not->toBeNull()
        ->and($announcement->user_id)->toBe($admin->id)
        ->and($announcement->is_pinned)->toBeTrue();

    $this->actingAs($admin)
        ->put(route('admin.announcements.update', $announcement), [
            'title' => 'Town Hall (Updated)',
            'body' => 'Moved to Monday.',
            'is_published' => true,
        ])
        ->assertRedirect(route('admin.announcements.index'));

    expect($announcement->fresh()->title)->toBe('Town Hall (Updated)');

    $this->actingAs($admin)
        ->delete(route('admin.announcements.destroy', $announcement))
        ->assertRedirect(route('admin.announcements.index'));

    expect(Announcement::find($announcement->id))->toBeNull();
});

test('staff cannot manage announcements', function () {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)
        ->get(route('admin.announcements.index'))
        ->assertForbidden();

    $this->actingAs($staff)
        ->post(route('admin.announcements.store'), ['title' => 'x', 'body' => 'y'])
        ->assertForbidden();
});

test('the header bell feed is shared with every authenticated page', function () {
    $staff = User::factory()->staff()->create();
    $staff->employee()->create([]);
    Announcement::factory()->create(['title' => 'Visible']);
    Announcement::factory()->unpublished()->create(['title' => 'Hidden']);

    $this->actingAs($staff)
        ->get(route('leaves.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('announcementFeed', 1)
            ->where('announcementFeed.0.title', 'Visible'),
        );
});

test('the header bell feed is empty for guests', function () {
    Announcement::factory()->create();

    $this->get('/')
        ->assertInertia(fn (Assert $page) => $page->where('announcementFeed', []));
});

test('published announcements appear on the staff dashboard', function () {
    $staff = User::factory()->staff()->create();
    $staff->employee()->create([]);
    Announcement::factory()->create(['title' => 'Visible']);
    Announcement::factory()->unpublished()->create(['title' => 'Hidden']);

    $this->actingAs($staff)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('staff/Dashboard')
            ->has('announcements', 1),
        );
});
