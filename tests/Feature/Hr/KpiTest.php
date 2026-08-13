<?php

use App\Models\Employee;
use App\Models\Kpi;
use App\Models\Position;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/**
 * KPIs are defined by HR against a position and read by everybody holding it.
 * Most of what follows is about that split: who may write them, and who may
 * see them.
 */
function kpiOfficer(): User
{
    return User::factory()->withModules(['hr'])->create();
}

it('records a KPI against a position and stamps who defined it', function (): void {
    $hr = kpiOfficer();
    $position = Position::factory()->create();

    $this->actingAs($hr)
        ->post(route('admin.positions.kpis.store', $position), [
            'name' => 'Customer Satisfaction',
            'description' => 'Post-contact survey average across the month.',
            'target' => '95% or higher',
            'weight' => 40,
        ])
        ->assertRedirect();

    $kpi = Kpi::sole();

    expect($kpi->position_id)->toBe($position->id)
        ->and($kpi->name)->toBe('Customer Satisfaction')
        ->and($kpi->target)->toBe('95% or higher')
        ->and((float) $kpi->weight)->toBe(40.0)
        ->and($kpi->created_by)->toBe($hr->id);
});

it('lists a position KPIs newest last, in the order they were defined', function (): void {
    $hr = kpiOfficer();
    $position = Position::factory()->create();

    $first = Kpi::factory()->for($position)->create(['name' => 'Quality']);
    $second = Kpi::factory()->for($position)->create(['name' => 'Adherence']);

    $this->actingAs($hr)
        ->get(route('admin.positions.kpis.index', $position))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/positions/Kpis')
            ->where('position.id', $position->id)
            ->has('kpis', 2)
            ->where('kpis.0.id', $first->id)
            ->where('kpis.1.id', $second->id),
        );
});

it('labels a weight without its trailing zeros', function (): void {
    $hr = kpiOfficer();
    $position = Position::factory()->create();

    Kpi::factory()->for($position)->weighing(12.5)->create();

    $this->actingAs($hr)
        ->get(route('admin.positions.kpis.index', $position))
        ->assertInertia(fn (Assert $page) => $page
            ->where('kpis.0.weight', 12.5)
            ->where('kpis.0.weight_label', '12.5%'),
        );
});

it('requires a name and a weight', function (): void {
    $position = Position::factory()->create();

    $this->actingAs(kpiOfficer())
        ->post(route('admin.positions.kpis.store', $position), [
            'name' => '',
            'weight' => '',
        ])
        ->assertSessionHasErrors(['name', 'weight']);
});

it('refuses a weight outside a single scorecard', function (float $weight): void {
    $position = Position::factory()->create();

    $this->actingAs(kpiOfficer())
        ->post(route('admin.positions.kpis.store', $position), [
            'name' => 'Quality',
            'weight' => $weight,
        ])
        ->assertSessionHasErrors('weight');
})->with([101, -1]);

it('accepts a partial scorecard, because KPIs are defined one at a time', function (): void {
    $position = Position::factory()->create();

    // 30% on its own is not a complete scorecard, and refusing it would make
    // the page impossible to use. The total is shown on screen instead.
    $this->actingAs(kpiOfficer())
        ->post(route('admin.positions.kpis.store', $position), [
            'name' => 'Quality',
            'weight' => 30,
        ])
        ->assertSessionHasNoErrors();

    expect(Kpi::sole()->weight)->toBe('30.00');
});

it('keeps an admin without HR access out of the KPI routes', function (): void {
    // Named under "positions", which Module::Hr claims -- so an unmapped
    // route group cannot quietly let Inventory in.
    $stranger = User::factory()->withModules(['inventory'])->create();
    $position = Position::factory()->create();

    $this->actingAs($stranger)
        ->get(route('admin.positions.kpis.index', $position))
        ->assertForbidden();

    $this->actingAs($stranger)
        ->post(route('admin.positions.kpis.store', $position), [
            'name' => 'Quality',
            'weight' => 10,
        ])
        ->assertForbidden();
});

it('keeps staff out of the KPI routes', function (): void {
    $staff = User::factory()->staff()->create();
    $position = Position::factory()->create();

    $this->actingAs($staff)
        ->get(route('admin.positions.kpis.index', $position))
        ->assertForbidden();
});

it('404s on a KPI belonging to a different position', function (): void {
    $hr = kpiOfficer();
    $position = Position::factory()->create();
    $kpi = Kpi::factory()->for(Position::factory()->create())->create();

    // Route-model binding resolves both independently, so the controller has
    // to confirm they belong together.
    $this->actingAs($hr)
        ->put(route('admin.positions.kpis.update', [$position, $kpi]), [
            'name' => 'Renamed',
            'weight' => 10,
        ])
        ->assertNotFound();

    $this->actingAs($hr)
        ->delete(route('admin.positions.kpis.destroy', [$position, $kpi]))
        ->assertNotFound();
});

it('removes a KPI', function (): void {
    $hr = kpiOfficer();
    $position = Position::factory()->create();
    $kpi = Kpi::factory()->for($position)->create();

    $this->actingAs($hr)
        ->delete(route('admin.positions.kpis.destroy', [$position, $kpi]))
        ->assertRedirect();

    expect(Kpi::count())->toBe(0);
});

it('takes a position KPIs with it when the position is deleted', function (): void {
    $position = Position::factory()->create();
    Kpi::factory()->for($position)->count(2)->create();

    $position->delete();

    expect(Kpi::count())->toBe(0);
});

it('shows an employee the KPIs of their own position', function (): void {
    $position = Position::factory()->create();
    $employee = Employee::factory()->create(['position_id' => $position->id]);
    $kpi = Kpi::factory()->for($position)->create(['name' => 'Quality Assurance']);

    $this->actingAs($employee->user)
        ->get(route('my.pds.show'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('kpis', 1)
            ->where('kpis.0.id', $kpi->id)
            ->where('kpis.0.name', 'Quality Assurance'),
        );
});

it('carries the position KPIs onto the staff record', function (): void {
    $position = Position::factory()->create();
    $employee = Employee::factory()->create(['position_id' => $position->id]);
    Kpi::factory()->for($position)->count(3)->create();

    $this->actingAs(kpiOfficer())
        ->get(route('admin.staff.show', $employee))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('kpis', 3)
            ->where('staff.position_id', $position->id),
        );
});

it('gives an employee with no position an empty scorecard rather than an error', function (): void {
    $employee = Employee::factory()->create(['position_id' => null]);

    $this->actingAs(kpiOfficer())
        ->get(route('admin.staff.show', $employee))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('kpis', 0)
            ->where('staff.position_id', null),
        );

    $this->actingAs($employee->user)
        ->get(route('my.pds.show'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('kpis', 0));
});

it('shows the KPIs on the position job description', function (): void {
    $position = Position::factory()->create();
    Kpi::factory()->for($position)->create();

    $this->actingAs(kpiOfficer())
        ->get(route('admin.positions.job-description.edit', $position))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('kpis', 1));
});
