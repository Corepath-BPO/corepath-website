<?php

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/**
 * Staff could see the newest four announcements, clamped to two lines, linking
 * nowhere. These cover the archive, the reading dialog, and the read state that
 * finally lets the bell badge reach zero.
 */
function staffMember(): User
{
    $staff = User::factory()->staff()->create();
    $staff->employee()->create([]);

    return $staff;
}

test('staff can list every published announcement, not just the newest few', function () {
    $staff = staffMember();
    Announcement::factory()->count(6)->create();
    Announcement::factory()->unpublished()->create(['title' => 'Draft']);

    $this->actingAs($staff)
        ->get(route('announcements.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('announcements/Index')
            ->has('announcements.data', 6)
            ->where('announcements.total', 6),
        );
});

test('the list carries the whole notice, so the dialog can show it in full', function () {
    $staff = staffMember();
    $announcement = Announcement::factory()->create([
        'title' => 'Payroll cut-off moved',
        'body' => str_repeat('A very long notice. ', 100),
    ]);

    $this->actingAs($staff)
        ->get(route('announcements.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('announcements.data.0.title', 'Payroll cut-off moved')
            ->where('announcements.data.0.body', $announcement->body),
        );
});

test('a link from the bell opens that announcement on arrival', function () {
    $staff = staffMember();
    Announcement::factory()->count(3)->create();
    $target = Announcement::factory()->create(['title' => 'Open me']);

    $this->actingAs($staff)
        ->get(route('announcements.index', ['open' => $target->id]))
        ->assertInertia(fn (Assert $page) => $page->where('open.title', 'Open me'));
});

test('nothing opens without the query, or for an announcement that is not published', function () {
    $staff = staffMember();
    $draft = Announcement::factory()->unpublished()->create();

    $this->actingAs($staff)
        ->get(route('announcements.index'))
        ->assertInertia(fn (Assert $page) => $page->where('open', null));

    $this->actingAs($staff)
        ->get(route('announcements.index', ['open' => $draft->id]))
        ->assertInertia(fn (Assert $page) => $page->where('open', null));
});

test('an unpublished announcement cannot be marked read', function () {
    $staff = staffMember();
    $announcement = Announcement::factory()->unpublished()->create();

    $this->actingAs($staff)
        ->post(route('announcements.read', $announcement))
        ->assertNotFound();
});

test('opening an announcement marks it read for that user only', function () {
    $staff = staffMember();
    $other = staffMember();
    $announcement = Announcement::factory()->create();

    $this->actingAs($staff)->post(route('announcements.read', $announcement));

    expect($announcement->readers()->whereKey($staff->id)->exists())->toBeTrue()
        ->and($announcement->readers()->whereKey($other->id)->exists())->toBeFalse();
});

test('reading twice keeps the first read date', function () {
    $staff = staffMember();
    $announcement = Announcement::factory()->create();

    $this->actingAs($staff)->post(route('announcements.read', $announcement));
    $first = $announcement->readers()->whereKey($staff->id)->first()->pivot->read_at;

    $this->travel(1)->hours();
    $this->actingAs($staff)->post(route('announcements.read', $announcement));

    expect($announcement->readers()->count())->toBe(1)
        ->and($announcement->readers()->whereKey($staff->id)->first()->pivot->read_at)
        ->toEqual($first);
});

test('the bell counts only what the reader has not opened', function () {
    $staff = staffMember();
    $announcements = Announcement::factory()->count(3)->create();
    Announcement::factory()->unpublished()->create();

    $this->actingAs($staff)
        ->get(route('leaves.index'))
        ->assertInertia(fn (Assert $page) => $page->where('unreadAnnouncements', 3));

    $this->actingAs($staff)->post(route('announcements.read', $announcements->first()));

    $this->actingAs($staff)
        ->get(route('leaves.index'))
        ->assertInertia(fn (Assert $page) => $page->where('unreadAnnouncements', 2));
});

test('marking all as read clears the badge', function () {
    $staff = staffMember();
    Announcement::factory()->count(4)->create();

    $this->actingAs($staff)->post(route('announcements.read-all'));

    $this->actingAs($staff)
        ->get(route('leaves.index'))
        ->assertInertia(fn (Assert $page) => $page->where('unreadAnnouncements', 0));
});

test('the unread count spans every announcement, not just the four on the bell', function () {
    $staff = staffMember();
    Announcement::factory()->count(9)->create();

    $this->actingAs($staff)
        ->get(route('leaves.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('announcementFeed', 4)
            ->where('unreadAnnouncements', 9),
        );
});

test('the feed says whether the reader has seen each one', function () {
    $staff = staffMember();
    $announcement = Announcement::factory()->create();

    $this->actingAs($staff)->post(route('announcements.read', $announcement));

    $this->actingAs($staff)
        ->get(route('leaves.index'))
        ->assertInertia(fn (Assert $page) => $page->where('announcementFeed.0.is_read', true));
});

test('guests are counted as having nothing unread', function () {
    Announcement::factory()->create();

    $this->get('/')
        ->assertInertia(fn (Assert $page) => $page->where('unreadAnnouncements', 0));
});

test('an announcement carries its actual date, not only how long ago it was', function () {
    $staff = staffMember();
    Announcement::factory()->create(['created_at' => '2026-05-12 09:00:00']);

    $this->actingAs($staff)
        ->get(route('leaves.index'))
        ->assertInertia(fn (Assert $page) => $page->where('announcementFeed.0.posted_on', 'May 12, 2026'));
});
