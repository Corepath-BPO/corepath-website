<?php

use App\Enums\EmploymentStatus;
use App\Enums\EvaluationRecommendation;
use App\Enums\EvaluationStatus;
use App\Enums\KpiReviewStatus;
use App\Models\Competency;
use App\Models\Employee;
use App\Models\EvaluationCompetency;
use App\Models\KpiReview;
use App\Models\PerformanceEvaluation;
use App\Models\User;
use App\Support\EvaluationOpener;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/**
 * A performance appraisal judges somebody's work and recommends what should
 * happen to their job. Most of what follows is about who may write it, who may
 * see it, and when.
 */
function appraiser(): User
{
    return User::factory()->withModules(['hr'])->create();
}

/**
 * Three competencies weighted 30/40/30, and an active employee.
 */
function employeeWithCompetencies(): Employee
{
    if (Competency::count() === 0) {
        foreach ([['Ownership', 30], ['Craft', 40], ['Candour', 30]] as [$name, $weight]) {
            Competency::factory()->create(['name' => $name, 'weight' => $weight]);
        }
    }

    return Employee::factory()->create(['employment_status' => EmploymentStatus::Active]);
}

function openEvaluation(Employee $employee, string $period = '2026-01-01'): ?PerformanceEvaluation
{
    return EvaluationOpener::open($employee, Carbon::parse($period));
}

function rateEvery(PerformanceEvaluation $evaluation, int $rating = 4): void
{
    $evaluation->evaluationCompetencies()->update(['rating' => $rating]);
}

/**
 * Released monthly KPI results across the first half.
 */
function releaseKpiMonths(Employee $employee, array $scores): void
{
    foreach ($scores as $index => $score) {
        KpiReview::factory()->create([
            'employee_id' => $employee->id,
            'period' => sprintf('2026-%02d-01', $index + 1),
            'status' => KpiReviewStatus::Released,
            'overall_score' => $score,
        ]);
    }
}

// --- Opening and the snapshot ---------------------------------------------

it('snapshots the competency list when the half is opened', function (): void {
    $employee = employeeWithCompetencies();

    $evaluation = openEvaluation($employee);

    expect($evaluation->evaluationCompetencies)->toHaveCount(3)
        ->and($evaluation->status)->toBe(EvaluationStatus::Draft)
        ->and($evaluation->periodLabel())->toBe('January to June 2026');

    $craft = $evaluation->evaluationCompetencies->firstWhere('competency_name', 'Craft');

    expect((float) $craft->competency_weight)->toBe(40.0)
        ->and($craft->rating)->toBeNull();
});

it('snapshots what each competency looks like and what each rating is called', function (): void {
    Competency::factory()->create([
        'name' => 'Reliability First',
        'indicators' => ['Consistently meets agreed deadlines.'],
        'levels' => ['Inconsistent', 'Consistent', 'Dependable', 'Builds reliable processes', 'Sets the standard'],
    ]);
    $employee = Employee::factory()->create(['employment_status' => EmploymentStatus::Active]);

    $evaluation = openEvaluation($employee);

    // Rewording the definition later must not rename a rating already given.
    Competency::query()->update(['levels' => ['a', 'b', 'c', 'd', 'e']]);

    $this->actingAs($employee->user)
        ->get(route('performance-evaluations.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('evaluations.0.competencies.0.indicators', ['Consistently meets agreed deadlines.'])
            ->where('evaluations.0.competencies.0.levels.1', 'Consistent'),
        );
});

it('leaves an opened appraisal untouched when a competency is reweighted', function (): void {
    $employee = employeeWithCompetencies();
    $evaluation = openEvaluation($employee);

    Competency::query()->where('name', 'Craft')->update(['name' => 'Craft (revised)', 'weight' => 80]);

    $craft = $evaluation->fresh()->evaluationCompetencies->firstWhere('competency_name', 'Craft');

    expect($craft)->not->toBeNull()
        ->and((float) $craft->competency_weight)->toBe(40.0);
});

it('keeps a row readable after its competency is deleted', function (): void {
    $employee = employeeWithCompetencies();
    $evaluation = openEvaluation($employee);

    Competency::query()->where('name', 'Candour')->delete();

    $row = $evaluation->fresh()->evaluationCompetencies->firstWhere('competency_name', 'Candour');

    expect($row)->not->toBeNull()
        ->and($row->competency_id)->toBeNull()
        ->and((float) $row->competency_weight)->toBe(30.0);
});

it('opens a half idempotently', function (): void {
    $employee = employeeWithCompetencies();

    $first = openEvaluation($employee);
    $second = openEvaluation($employee, '2026-05-20');

    // Any date inside the half is the same half.
    expect($second->id)->toBe($first->id)
        ->and(PerformanceEvaluation::count())->toBe(1)
        ->and(EvaluationCompetency::count())->toBe(3);
});

it('does not open an appraisal when there is nothing to appraise against', function (): void {
    // No competencies defined at all.
    $employee = Employee::factory()->create(['employment_status' => EmploymentStatus::Active]);

    expect(openEvaluation($employee))->toBeNull();

    $separated = employeeWithCompetencies();
    $separated->update(['employment_status' => EmploymentStatus::Resigned]);

    expect(openEvaluation($separated))->toBeNull();
});

it('opens the half for everyone still employed', function (): void {
    employeeWithCompetencies();
    employeeWithCompetencies();
    Employee::factory()->create(['employment_status' => EmploymentStatus::Resigned]);

    $result = EvaluationOpener::openHalf(Carbon::parse('2026-01-01'));

    expect($result['opened'])->toBe(2)
        ->and(EvaluationOpener::openHalf(Carbon::parse('2026-01-01'))['opened'])->toBe(0)
        ->and(PerformanceEvaluation::count())->toBe(2);
});

// --- The privacy rule ------------------------------------------------------

it('withholds HR ratings, scores and the recommendation from a draft', function (): void {
    $employee = employeeWithCompetencies();
    $evaluation = openEvaluation($employee);
    rateEvery($evaluation, 5);
    $evaluation->update([
        'overall_remarks' => 'Strong half.',
        'recommendation' => EvaluationRecommendation::Promote,
    ]);

    // The employee reaches the draft -- it is where they self-assess -- but
    // HR's half is absent from the payload, not merely hidden on screen.
    $this->actingAs($employee->user)
        ->get(route('performance-evaluations.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('evaluations', 1)
            ->where('evaluations.0.status', 'draft')
            ->missing('evaluations.0.overall_percent')
            ->missing('evaluations.0.supervisor_competency_percent')
            ->missing('evaluations.0.overall_remarks')
            ->missing('evaluations.0.recommendation')
            ->missing('evaluations.0.kpi_average')
            ->missing('evaluations.0.competencies.0.rating')
            ->has('evaluations.0.competencies.0.self_rating'),
        );
});

it('shows HR everything on the same draft', function (): void {
    $employee = employeeWithCompetencies();
    $evaluation = openEvaluation($employee);
    rateEvery($evaluation, 5);

    $this->actingAs(appraiser())
        ->get(route('admin.performance-evaluations.show', $evaluation))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/performance-evaluations/Show')
            ->where('evaluation.competencies.0.rating', 5)
            ->has('evaluation.recommendation')
            ->has('recommendationOptions'),
        );
});

// --- The blend -------------------------------------------------------------

it('scores the release as the review form does: KPI at 75%, the supervisor alone at 25%', function (): void {
    $employee = employeeWithCompetencies();
    releaseKpiMonths($employee, [4.10, 4.30, 3.90, 4.20, 4.00, 4.40]);

    $evaluation = openEvaluation($employee);
    $rows = $evaluation->evaluationCompetencies;
    $evaluation->evaluationCompetencies()->update(['self_rating' => 5]);
    $evaluation->markSelfAssessed();

    $hr = appraiser();

    $this->actingAs($hr)
        ->put(route('admin.performance-evaluations.update', $evaluation), [
            'recommendation' => EvaluationRecommendation::Regularize->value,
            'competencies' => [
                ['id' => $rows->firstWhere('competency_name', 'Ownership')->id, 'rating' => 4, 'development_rating' => 3],
                ['id' => $rows->firstWhere('competency_name', 'Craft')->id, 'rating' => 5, 'development_rating' => 4],
                ['id' => $rows->firstWhere('competency_name', 'Candour')->id, 'rating' => 3],
            ],
        ])
        ->assertRedirect();

    expect($evaluation->evaluationCompetencies()->pluck('development_rating')->all())->toBe([3, 4, null]);

    $this->actingAs($hr)
        ->post(route('admin.performance-evaluations.release', $evaluation))
        ->assertRedirect();

    $evaluation->refresh();

    // KPI months average 4.15 = 83%. Supervisor 4.10 = 82%; the self 100% is
    // stamped beside it but not counted. 83 x 0.75 + 82 x 0.25 = 62.25 + 20.5.
    // Saving the ratings records the supervisor's development levels too.
    expect((float) $evaluation->kpi_average)->toBe(4.15)
        ->and((float) $evaluation->kpi_percent)->toBe(83.0)
        ->and((float) $evaluation->competency_score)->toBe(4.10)
        ->and((float) $evaluation->supervisor_competency_percent)->toBe(82.0)
        ->and((float) $evaluation->self_competency_percent)->toBe(100.0)
        ->and((float) $evaluation->competency_percent)->toBe(82.0)
        ->and((float) $evaluation->overall_percent)->toBe(82.75)
        ->and((float) $evaluation->kpi_weight)->toBe(75.0)
        ->and((float) $evaluation->competency_weight)->toBe(25.0)
        ->and($evaluation->overall_score)->toBeNull()
        ->and($evaluation->kpi_breakdown)->toHaveCount(6)
        ->and($evaluation->recommendation)->toBe(EvaluationRecommendation::Regularize)
        ->and($evaluation->evaluated_by)->toBe($hr->id);
});

it('never restates a released appraisal', function (): void {
    $employee = employeeWithCompetencies();
    releaseKpiMonths($employee, [4.00, 4.00]);
    $evaluation = openEvaluation($employee);
    rateEvery($evaluation, 4);

    $this->actingAs(appraiser())->post(route('admin.performance-evaluations.release', $evaluation));

    expect((float) $evaluation->fresh()->overall_percent)->toBe(80.0);

    // None of these may move a figure somebody has already been shown.
    config(['performance.kpi_weight' => 10, 'performance.competency_weight' => 90]);
    Competency::query()->update(['weight' => 99]);
    KpiReview::query()->delete();

    $evaluation->refresh();

    expect((float) $evaluation->overall_percent)->toBe(80.0)
        ->and((float) $evaluation->kpi_average)->toBe(4.0)
        ->and($evaluation->kpi_breakdown)->toHaveCount(2);
});

it('falls back to competencies alone for somebody with no released KPI months', function (): void {
    $employee = employeeWithCompetencies();
    $evaluation = openEvaluation($employee);
    rateEvery($evaluation, 3);

    $this->actingAs(appraiser())
        ->post(route('admin.performance-evaluations.release', $evaluation))
        ->assertRedirect();

    $evaluation->refresh();

    // The row says what it did rather than averaging against a zero nobody earned.
    expect($evaluation->kpi_average)->toBeNull()
        ->and((float) $evaluation->kpi_weight)->toBe(0.0)
        ->and((float) $evaluation->competency_weight)->toBe(100.0)
        ->and((float) $evaluation->overall_percent)->toBe(60.0);
});

// --- Release gating --------------------------------------------------------

it('refuses to release while any competency is unrated', function (): void {
    $employee = employeeWithCompetencies();
    $evaluation = openEvaluation($employee);
    $rows = $evaluation->evaluationCompetencies;
    $hr = appraiser();

    $this->actingAs($hr)
        ->put(route('admin.performance-evaluations.update', $evaluation), [
            'competencies' => [
                ['id' => $rows[0]->id, 'rating' => 4],
                ['id' => $rows[1]->id, 'rating' => null],
                ['id' => $rows[2]->id, 'rating' => null],
            ],
        ])
        ->assertRedirect();

    $this->actingAs($hr)
        ->post(route('admin.performance-evaluations.release', $evaluation))
        ->assertStatus(422);

    expect($evaluation->fresh()->status)->toBe(EvaluationStatus::Draft);
});

it('refuses to release or rescore twice', function (): void {
    $employee = employeeWithCompetencies();
    $evaluation = openEvaluation($employee);
    rateEvery($evaluation, 4);
    $hr = appraiser();

    $this->actingAs($hr)->post(route('admin.performance-evaluations.release', $evaluation))->assertRedirect();
    $this->actingAs($hr)->post(route('admin.performance-evaluations.release', $evaluation))->assertForbidden();

    $this->actingAs($hr)
        ->put(route('admin.performance-evaluations.update', $evaluation), [
            'competencies' => [['id' => $evaluation->evaluationCompetencies->first()->id, 'rating' => 1]],
        ])
        ->assertForbidden();
});

// --- Self-assessment and acknowledgement ----------------------------------

it('lets the employee rate themselves once', function (): void {
    $employee = employeeWithCompetencies();
    $evaluation = openEvaluation($employee);

    $payload = [
        'self_remarks' => 'A good half.',
        'competencies' => $evaluation->evaluationCompetencies
            ->map(fn (EvaluationCompetency $row): array => [
                'id' => $row->id,
                'self_rating' => 4,
                'self_remarks' => 'Held my own.',
                'development_self_rating' => 3,
            ])->all(),
    ];

    $this->actingAs($employee->user)
        ->put(route('performance-evaluations.self-assessment', $evaluation), $payload)
        ->assertRedirect();

    $evaluation->refresh();
    $submittedAt = $evaluation->self_assessed_at;

    expect($submittedAt)->not->toBeNull()
        ->and($evaluation->self_remarks)->toBe('A good half.')
        ->and($evaluation->evaluationCompetencies()->pluck('development_self_rating')->unique()->all())->toBe([3]);

    $this->travel(1)->hours();

    $this->actingAs($employee->user)
        ->put(route('performance-evaluations.self-assessment', $evaluation), $payload)
        ->assertForbidden();

    expect($evaluation->fresh()->self_assessed_at->equalTo($submittedAt))->toBeTrue();
});

it('requires every competency to be rated in a self-assessment', function (): void {
    $employee = employeeWithCompetencies();
    $evaluation = openEvaluation($employee);

    $this->actingAs($employee->user)
        ->put(route('performance-evaluations.self-assessment', $evaluation), [
            'competencies' => [['id' => $evaluation->evaluationCompetencies->first()->id, 'self_rating' => null]],
        ])
        ->assertSessionHasErrors(['competencies.0.self_rating', 'competencies.0.development_self_rating']);
});

it('releases without the employee ever self-assessing', function (): void {
    $employee = employeeWithCompetencies();
    $evaluation = openEvaluation($employee);
    rateEvery($evaluation, 3);

    // A silent employee must not be able to freeze the cycle.
    $this->actingAs(appraiser())
        ->post(route('admin.performance-evaluations.release', $evaluation))
        ->assertRedirect();

    expect($evaluation->fresh()->status)->toBe(EvaluationStatus::Released)
        ->and($evaluation->fresh()->self_assessed_at)->toBeNull();
});

it('lets the employee acknowledge a released appraisal, once, and nobody else ever', function (): void {
    $employee = employeeWithCompetencies();
    $evaluation = openEvaluation($employee);
    rateEvery($evaluation, 4);
    $this->actingAs(appraiser())->post(route('admin.performance-evaluations.release', $evaluation));

    $other = employeeWithCompetencies();

    $this->actingAs(appraiser())
        ->post(route('performance-evaluations.acknowledge', $evaluation))
        ->assertForbidden();

    $this->actingAs($other->user)
        ->post(route('performance-evaluations.acknowledge', $evaluation))
        ->assertForbidden();

    $this->actingAs($employee->user)
        ->post(route('performance-evaluations.acknowledge', $evaluation))
        ->assertRedirect();

    $evaluation->refresh();
    $acknowledgedAt = $evaluation->acknowledged_at;

    expect($evaluation->status)->toBe(EvaluationStatus::Acknowledged);

    $this->travel(1)->hours();

    $this->actingAs($employee->user)
        ->post(route('performance-evaluations.acknowledge', $evaluation))
        ->assertForbidden();

    expect($evaluation->fresh()->acknowledged_at->equalTo($acknowledgedAt))->toBeTrue();
});

it('cannot acknowledge an appraisal that has not been released', function (): void {
    $employee = employeeWithCompetencies();
    $evaluation = openEvaluation($employee);

    $this->actingAs($employee->user)
        ->post(route('performance-evaluations.acknowledge', $evaluation))
        ->assertForbidden();
});

it('never shows one employee another employee appraisals', function (): void {
    $employee = employeeWithCompetencies();
    openEvaluation($employee);

    $other = employeeWithCompetencies();

    $this->actingAs($other->user)
        ->get(route('performance-evaluations.index'))
        ->assertInertia(fn (Assert $page) => $page->has('evaluations', 0));
});

// --- Who may reach the admin side -----------------------------------------

it('keeps an admin without HR access out of the appraisal and competency routes', function (): void {
    // "competencies" and "performance-evaluations" are both registered in
    // Module::Hr->routeGroups(). Without that an unmapped admin group fails
    // open and Inventory reads everyone's appraisal.
    $stranger = User::factory()->withModules(['inventory'])->create();
    $employee = employeeWithCompetencies();
    $evaluation = openEvaluation($employee);

    $this->actingAs($stranger)->get(route('admin.performance-evaluations.index'))->assertForbidden();
    $this->actingAs($stranger)->get(route('admin.performance-evaluations.show', $evaluation))->assertForbidden();
    $this->actingAs($stranger)->get(route('admin.performance-evaluations.pdf', $evaluation))->assertForbidden();
    $this->actingAs($stranger)->get(route('admin.performance-evaluations.excel', $evaluation))->assertForbidden();
    $this->actingAs($stranger)->get(route('admin.competencies.index'))->assertForbidden();
    $this->actingAs($stranger)
        ->post(route('admin.competencies.store'), ['name' => 'Sneaky', 'weight' => 10])
        ->assertForbidden();
});

it('keeps staff out of the admin routes', function (): void {
    $employee = employeeWithCompetencies();

    $this->actingAs($employee->user)
        ->get(route('admin.performance-evaluations.index'))
        ->assertForbidden();

    // Their own appraisal included: the export is HR's, like the scoring page.
    $evaluation = openEvaluation($employee);

    $this->actingAs($employee->user)
        ->get(route('admin.performance-evaluations.pdf', $evaluation))
        ->assertForbidden();

    $this->actingAs($employee->user)
        ->get(route('admin.competencies.index'))
        ->assertForbidden();
});

// --- Competency CRUD -------------------------------------------------------

it('records a competency and stamps who defined it', function (): void {
    $hr = appraiser();

    $this->actingAs($hr)
        ->post(route('admin.competencies.store'), [
            'name' => 'Dependability',
            'description' => 'Does what they said they would, when they said it.',
            'weight' => 25,
        ])
        ->assertRedirect();

    $competency = Competency::sole();

    expect($competency->name)->toBe('Dependability')
        ->and((float) $competency->weight)->toBe(25.0)
        ->and($competency->created_by)->toBe($hr->id);
});

it('refuses a competency weight outside a single set', function (float $weight): void {
    $this->actingAs(appraiser())
        ->post(route('admin.competencies.store'), ['name' => 'Craft', 'weight' => $weight])
        ->assertSessionHasErrors('weight');
})->with([101, -1]);

it('records a competency with its indicators and five named levels', function (): void {
    $levels = ['Inconsistent', 'Consistent', 'Dependable', 'Builds reliable processes', 'Sets the standard'];

    $this->actingAs(appraiser())
        ->post(route('admin.competencies.store'), [
            'name' => 'Reliability First',
            'weight' => 11.11,
            'indicators' => ['Consistently meets agreed deadlines.', 'Requires fewer reminders.'],
            'levels' => $levels,
        ])
        ->assertSessionHasNoErrors();

    expect(Competency::sole()->levels)->toBe($levels)
        ->and(Competency::sole()->indicators)->toHaveCount(2);
});

it('refuses a partly named rating scale', function (array $levels): void {
    $this->actingAs(appraiser())
        ->post(route('admin.competencies.store'), ['name' => 'Craft', 'weight' => 10, 'levels' => $levels])
        ->assertSessionHasErrors();

    expect(Competency::count())->toBe(0);
})->with([
    'four of five' => [['a', 'b', 'c', 'd']],
    'one left blank' => [['a', 'b', '', 'd', 'e']],
]);

// --- The queue -------------------------------------------------------------

it('lists every active employee for the chosen half', function (): void {
    $employee = employeeWithCompetencies();
    openEvaluation($employee, '2026-01-01');

    $this->actingAs(appraiser())
        ->get(route('admin.performance-evaluations.index', ['period' => '2026-1']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/performance-evaluations/Index')
            ->where('period', '2026-1')
            ->where('periodLabel', 'January to June 2026')
            ->where('prevPeriod', '2025-2')
            ->where('nextPeriod', '2026-2')
            ->where('competencyCount', 3)
            ->has('rows', 1)
            ->where('rows.0.evaluation.status', 'draft'),
        );

    $this->actingAs(appraiser())
        ->get(route('admin.performance-evaluations.index', ['period' => '2026-2']))
        ->assertInertia(fn (Assert $page) => $page->where('rows.0.evaluation', null));
});

it('falls back to the current half on an unparseable period', function (): void {
    $expected = now()->year.'-'.(now()->month >= 7 ? 2 : 1);

    $this->actingAs(appraiser())
        ->get(route('admin.performance-evaluations.index', ['period' => 'nonsense']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('period', $expected));
});

// --- Where the appraisals surface -----------------------------------------

it('carries the appraisals onto the staff record and the employee 201 File', function (): void {
    $employee = employeeWithCompetencies();
    openEvaluation($employee);

    $this->actingAs(appraiser())
        ->get(route('admin.staff.show', $employee))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('evaluations', 1));

    $this->actingAs($employee->user)
        ->get(route('my.pds.show'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('evaluations', 1));
});

it('counts what the employee owes for the sidebar badge', function (): void {
    $employee = employeeWithCompetencies();
    $draft = openEvaluation($employee, '2026-01-01');
    $released = openEvaluation($employee, '2026-07-01');
    rateEvery($released, 4);
    $this->actingAs(appraiser())->post(route('admin.performance-evaluations.release', $released));

    $this->actingAs($employee->user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('evaluationsAwaitingMe', 2));

    $draft->markSelfAssessed();
    $released->acknowledge();

    $this->actingAs($employee->user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('evaluationsAwaitingMe', 0));
});

it('lists and shows employees by uppercase legal name, A to Z', function (): void {
    $zamora = employeeWithCompetencies();
    $zamora->pds()->create(['surname' => 'Zamora', 'first_name' => 'Ana', 'middle_name' => 'Reyes']);
    $delaCruz = employeeWithCompetencies();
    $delaCruz->pds()->create(['surname' => 'Dela Cruz', 'first_name' => 'Juan', 'middle_name' => 'Santos', 'name_extension' => 'Sr']);
    $evaluation = openEvaluation($zamora);

    $this->actingAs(appraiser())
        ->get(route('admin.performance-evaluations.index', ['period' => '2026-1']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('rows.0.name', 'DELA CRUZ, JUAN SANTOS SR')
            ->where('rows.1.name', 'ZAMORA, ANA REYES'));

    $this->get(route('admin.performance-evaluations.show', $evaluation))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('employee.name', 'ZAMORA, ANA REYES'));
});
