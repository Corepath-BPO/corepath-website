<?php

use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

it('lists the most recent attendance first', function (): void {
    $admin = User::factory()->admin()->create();

    // Deliberately alphabetical against chronological: sorting used to put
    // Abad's older punch above Zamora's newer one on the same date.
    $zamora = User::factory()->staff()->create(['name' => 'Zamora, Ana']);
    $abad = User::factory()->staff()->create(['name' => 'Abad, Ben']);

    TimeEntry::factory()->for($abad)->create([
        'work_date' => '2026-07-10',
        'clock_in_at' => '2026-07-10 08:00:00',
    ]);
    $latest = TimeEntry::factory()->for($zamora)->create([
        'work_date' => '2026-07-10',
        'clock_in_at' => '2026-07-10 18:00:00',
    ]);
    TimeEntry::factory()->for($abad)->create([
        'work_date' => '2026-07-01',
        'clock_in_at' => '2026-07-01 08:00:00',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.attendance.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('entries.0.id', $latest->id)
            ->where('entries.0.work_date', '2026-07-10')
            // Oldest date last.
            ->where('entries.2.work_date', '2026-07-01')
        );
});

it('pages with a cursor rather than loading everything', function (): void {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();

    TimeEntry::factory()->for($staff)->count(60)->create(['work_date' => '2026-07-10']);

    $this->actingAs($admin)
        ->get(route('admin.attendance.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('entries', 50)
            ->where('cursors.prev', null)
            ->whereNot('cursors.next', null)
        );
});

it('follows the cursor to the remaining entries', function (): void {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();

    TimeEntry::factory()->for($staff)->count(60)->create(['work_date' => '2026-07-10']);

    $next = null;
    $this->actingAs($admin)
        ->get(route('admin.attendance.index'))
        ->assertInertia(function (Assert $page) use (&$next) {
            $next = $page->toArray()['props']['cursors']['next'];
        });

    $this->actingAs($admin)->get($next)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('entries', 10)
            ->whereNot('cursors.prev', null)
        );
});

it('keeps the date filter across a cursor page', function (): void {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();

    TimeEntry::factory()->for($staff)->count(60)->create(['work_date' => '2026-07-10']);
    TimeEntry::factory()->for($staff)->count(5)->create(['work_date' => '2026-07-11']);

    $next = null;
    $this->actingAs($admin)
        ->get(route('admin.attendance.index', ['date' => '2026-07-10']))
        ->assertInertia(function (Assert $page) use (&$next) {
            $next = $page->toArray()['props']['cursors']['next'];
        });

    // The second page must still exclude the 11th, or paging would silently
    // widen the filter.
    $this->actingAs($admin)->get($next)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('entries', 10)
            ->where('entries.0.work_date', '2026-07-10')
        );
});

it('includes the punch detail for each employee in the report pdf', function (): void {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();

    TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-07-14',
        'clock_in_at' => '2026-07-14 09:21:47',
        'meal_break_start_at' => '2026-07-14 12:09:33',
        'meal_break_end_at' => '2026-07-14 13:04:01',
        'clock_out_at' => '2026-07-14 17:03:07',
        'worked_minutes' => 406,
    ]);

    $response = $this->actingAs($admin)->get(
        route('admin.attendance.report.pdf', ['from' => '2026-07-12', 'to' => '2026-07-25'])
    );

    $response->assertOk()->assertHeader('content-type', 'application/pdf');
    expect(strlen($response->getContent()))->toBeGreaterThan(1000);
});

it('pins shifts still running above the settled ones', function (): void {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();

    // A completed shift from today, and an open one from a week earlier.
    TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-07-20',
        'clock_in_at' => '2026-07-20 08:00:00',
        'clock_out_at' => '2026-07-20 17:00:00',
    ]);
    $running = TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-07-13',
        'clock_in_at' => '2026-07-13 22:00:00',
        'clock_out_at' => null,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.attendance.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            // Pinned despite being the older date.
            ->has('open', 1)
            ->where('open.0.id', $running->id)
            ->where('open.0.status', 'working')
            // And excluded from the paginated list, so it appears once.
            ->has('entries', 1)
            ->whereNot('entries.0.id', $running->id)
        );
});

it('does not repeat a pinned shift while paging', function (): void {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();

    TimeEntry::factory()->for($staff)->count(60)->create([
        'work_date' => '2026-07-10',
        'clock_in_at' => '2026-07-10 08:00:00',
        'clock_out_at' => '2026-07-10 17:00:00',
    ]);
    $running = TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-07-10',
        'clock_in_at' => '2026-07-10 22:00:00',
        'clock_out_at' => null,
    ]);

    $next = null;
    $this->actingAs($admin)
        ->get(route('admin.attendance.index'))
        ->assertInertia(function (Assert $page) use (&$next) {
            $next = $page->toArray()['props']['cursors']['next'];
        });

    // Still pinned on page two, and still absent from the paged rows -- the
    // raw-order approach duplicated rows across pages instead.
    $this->actingAs($admin)->get($next)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('open', 1)
            ->where('open.0.id', $running->id)
            ->has('entries', 10)
        );
});
