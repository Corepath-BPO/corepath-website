<?php

use App\Models\Employee;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

it('keeps legal name order across forward and backward cursor pages', function () {
    $admin = User::factory()->admin()->create();
    foreach (['Zamora', 'Abad', 'de la Cruz'] as $surname) {
        $employee = Employee::factory()->create();
        $employee->pds()->create(['surname' => $surname, 'first_name' => 'Ana', 'middle_name' => 'Reyes']);
        TimeEntry::factory()->for($employee->user)->count(21)->create(['work_date' => '2026-07-10']);
    }

    $first = $this->actingAs($admin)->get(route('admin.attendance.index'))->assertSuccessful()->viewData('page')['props'];
    expect(array_column($first['entries'], 'employee_name'))->toBe([
        ...array_fill(0, 21, 'ABAD, ANA REYES'),
        ...array_fill(0, 21, 'DE LA CRUZ, ANA REYES'),
        ...array_fill(0, 8, 'ZAMORA, ANA REYES'),
    ]);

    $second = $this->get($first['cursors']['next'])->assertSuccessful()->viewData('page')['props'];
    expect($second['entries'])->toHaveCount(13)
        ->and(array_unique(array_column($second['entries'], 'employee_name')))->toBe(['ZAMORA, ANA REYES'])
        ->and(array_intersect(array_column($first['entries'], 'id'), array_column($second['entries'], 'id')))->toBe([]);

    $previous = $this->get($second['cursors']['prev'])->assertSuccessful()->viewData('page')['props'];
    expect(array_column($previous['entries'], 'id'))->toBe(array_column($first['entries'], 'id'));
});

it('lists attendance alphabetically then newest first for each employee', function (): void {
    $admin = User::factory()->admin()->create();

    // Names take precedence over the time and date of the punch.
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
            ->where('entries.0.employee_name', 'ABAD, BEN')
            ->where('entries.0.work_date', '2026-07-10')
            ->where('entries.1.work_date', '2026-07-01')
            ->where('entries.2.id', $latest->id)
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

it('shows running shifts on the first page only', function (): void {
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

    // Gone on page two. Repeating it there looked like a broken sort: paging
    // to older records but still seeing today's open shift at the top.
    $this->actingAs($admin)->get($next)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('open', 0)
            ->has('entries', 10)
        );
});
