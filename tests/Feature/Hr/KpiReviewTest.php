<?php

use App\Enums\EmploymentStatus;
use App\Enums\KpiReviewStatus;
use App\Models\Employee;
use App\Models\Kpi;
use App\Models\KpiReview;
use App\Models\KpiScore;
use App\Models\Position;
use App\Models\User;
use App\Support\KpiReviewOpener;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/**
 * A KPI review is a judgement of somebody's work. Most of what follows is
 * about who may write it, who may see it, and when.
 */
function reviewOfficer(): User
{
    return User::factory()->withModules(['hr'])->create();
}

/**
 * An active employee in a position carrying three KPIs weighted 40/35/25.
 *
 * @return array{0: Employee, 1: Position}
 */
function employeeWithKpis(): array
{
    $position = Position::factory()->create();

    foreach ([['Quality', 40], ['Adherence', 35], ['CSAT', 25]] as [$name, $weight]) {
        Kpi::factory()->for($position)->create(['name' => $name, 'weight' => $weight]);
    }

    $employee = Employee::factory()->create([
        'position_id' => $position->id,
        'employment_status' => EmploymentStatus::Active,
    ]);

    return [$employee, $position];
}

function openReview(Employee $employee, string $period = '2026-08'): ?KpiReview
{
    return KpiReviewOpener::open($employee, Carbon::parse($period.'-01'));
}

function scoreEvery(KpiReview $review, int $rating = 4): void
{
    $review->scores()->update(['rating' => $rating]);
}

// --- Opening and the snapshot ---------------------------------------------

it('snapshots the position KPIs onto the review when the month is opened', function (): void {
    [$employee] = employeeWithKpis();

    $review = openReview($employee);

    expect($review->scores)->toHaveCount(3)
        ->and($review->status)->toBe(KpiReviewStatus::Draft)
        ->and($review->period->format('Y-m'))->toBe('2026-08');

    $quality = $review->scores->firstWhere('kpi_name', 'Quality');

    expect((float) $quality->kpi_weight)->toBe(40.0)
        ->and($quality->rating)->toBeNull();
});

it('pins the period to the first of the month', function (): void {
    [$employee] = employeeWithKpis();

    $review = KpiReviewOpener::open($employee, Carbon::parse('2026-08-27'));

    // Otherwise the unique index on (employee_id, period) would let one month
    // be opened thirty-one times.
    expect($review->fresh()->getRawOriginal('period'))->toBe('2026-08-01');
});

it('leaves an existing review untouched when a KPI is later retargeted', function (): void {
    [$employee, $position] = employeeWithKpis();
    $review = openReview($employee);

    $position->kpis()->where('name', 'Quality')->update([
        'name' => 'Quality (revised)',
        'target' => '99%',
        'weight' => 70,
    ]);

    // The whole reason the snapshot exists: a month already scored must not be
    // silently restated by an edit made afterwards.
    $quality = $review->fresh()->scores->firstWhere('kpi_name', 'Quality');

    expect($quality)->not->toBeNull()
        ->and((float) $quality->kpi_weight)->toBe(40.0);
});

it('keeps a score readable after its KPI is deleted', function (): void {
    [$employee, $position] = employeeWithKpis();
    $review = openReview($employee);

    $position->kpis()->where('name', 'CSAT')->delete();

    $score = $review->fresh()->scores->firstWhere('kpi_name', 'CSAT');

    expect($score)->not->toBeNull()
        ->and($score->kpi_id)->toBeNull()
        ->and((float) $score->kpi_weight)->toBe(25.0);
});

it('opens a month idempotently', function (): void {
    [$employee] = employeeWithKpis();

    $first = openReview($employee);
    $second = openReview($employee);

    expect($second->id)->toBe($first->id)
        ->and(KpiReview::count())->toBe(1)
        ->and(KpiScore::count())->toBe(3);
});

it('does not open a review for somebody with nothing to be measured on', function (): void {
    $noPosition = Employee::factory()->create(['position_id' => null]);
    $emptyPosition = Employee::factory()->create(['position_id' => Position::factory()->create()->id]);

    [$separated] = employeeWithKpis();
    $separated->update(['employment_status' => EmploymentStatus::Resigned]);

    expect(openReview($noPosition))->toBeNull()
        ->and(openReview($emptyPosition))->toBeNull()
        ->and(openReview($separated))->toBeNull();
});

it('opens the month for everyone eligible and reports what it skipped', function (): void {
    [$first] = employeeWithKpis();
    [$second] = employeeWithKpis();
    Employee::factory()->create(['position_id' => null]);

    $result = KpiReviewOpener::openMonth(Carbon::parse('2026-08-01'));

    expect($result['opened'])->toBe(2)
        ->and($result['skipped'])->toBe(1)
        ->and(KpiReviewOpener::countWithoutKpis())->toBe(1);

    // Pressing it again claims nothing rather than redoing the work.
    expect(KpiReviewOpener::openMonth(Carbon::parse('2026-08-01'))['opened'])->toBe(0)
        ->and(KpiReview::count())->toBe(2)
        ->and([$first->id, $second->id])->toHaveCount(2);
});

// --- The privacy rule ------------------------------------------------------

it('withholds HR ratings from the employee while the review is a draft', function (): void {
    [$employee] = employeeWithKpis();
    $review = openReview($employee);
    scoreEvery($review, 5);
    $review->update(['overall_remarks' => 'Strong month.']);

    // The employee reaches the draft -- it is where they self-assess -- but
    // HR's half is absent from the payload, not merely hidden on screen.
    $this->actingAs($employee->user)
        ->get(route('kpi-reviews.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('reviews', 1)
            ->where('reviews.0.status', 'draft')
            ->missing('reviews.0.overall_score')
            ->missing('reviews.0.overall_remarks')
            ->missing('reviews.0.scores.0.rating')
            ->missing('reviews.0.scores.0.remarks')
            ->has('reviews.0.scores.0.self_rating'),
        );
});

it('shows HR the ratings on the same draft', function (): void {
    [$employee] = employeeWithKpis();
    $review = openReview($employee);
    scoreEvery($review, 5);

    $this->actingAs(reviewOfficer())
        ->get(route('admin.kpi-reviews.show', $review))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('review.scores.0.rating', 5)
            ->has('review.overall_remarks'),
        );
});

it('shows the employee everything once released', function (): void {
    [$employee] = employeeWithKpis();
    $review = openReview($employee);
    scoreEvery($review, 4);

    $this->actingAs(reviewOfficer())
        ->post(route('admin.kpi-reviews.release', $review))
        ->assertRedirect();

    $this->actingAs($employee->user)
        ->get(route('kpi-reviews.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('reviews.0.status', 'released')
            ->where('reviews.0.overall_score', 4)
            ->where('reviews.0.overall_band', 'Exceeds Expectations')
            ->where('reviews.0.scores.0.rating', 4),
        );
});

// --- Self-assessment -------------------------------------------------------

/**
 * @return array{external_score: string, external_report: UploadedFile}
 */
function monthReport(string $score = '96.4'): array
{
    return [
        'external_score' => $score,
        'external_report' => UploadedFile::fake()->create('kpi-october.pdf', 120, 'application/pdf'),
    ];
}

it('lets the employee rate each KPI themselves, once', function (): void {
    [$employee] = employeeWithKpis();
    $review = openReview($employee);

    $payload = [
        'self_remarks' => 'A steady month.',
        'scores' => $review->scores->map(fn (KpiScore $score): array => [
            'id' => $score->id,
            'self_rating' => 4,
            'self_remarks' => 'Met the target.',
        ])->all(),
    ];

    $this->actingAs($employee->user)
        ->put(route('kpi-reviews.self-assessment', $review), $payload)
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $review->refresh();

    expect($review->isSelfAssessed())->toBeTrue()
        ->and($review->self_remarks)->toBe('A steady month.')
        ->and($review->scores->first()->self_rating)->toBe(4)
        ->and($review->hasExternalReport())->toBeFalse();

    $this->actingAs($employee->user)
        ->put(route('kpi-reviews.self-assessment', $review), $payload)
        ->assertForbidden();
});

it('requires every KPI to be rated when no report is uploaded', function (): void {
    [$employee] = employeeWithKpis();
    $review = openReview($employee);

    $this->actingAs($employee->user)
        ->put(route('kpi-reviews.self-assessment', $review), [
            'scores' => [['id' => $review->scores->first()->id, 'self_rating' => null]],
        ])
        ->assertSessionHasErrors('scores.0.self_rating');

    $this->actingAs($employee->user)
        ->put(route('kpi-reviews.self-assessment', $review), [])
        ->assertSessionHasErrors('scores');

    expect($review->fresh()->isSelfAssessed())->toBeFalse();
});

it('lets the employee submit one report and its final score instead, once', function (): void {
    Storage::fake('local');

    [$employee] = employeeWithKpis();
    $review = openReview($employee);

    // Ratings sent alongside a report are dropped: the report scores the month.
    $this->actingAs($employee->user)
        ->put(route('kpi-reviews.self-assessment', $review), [
            ...monthReport(),
            'scores' => $review->scores->map(fn (KpiScore $score): array => ['id' => $score->id, 'self_rating' => 4])->all(),
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $review->refresh();
    $submittedAt = $review->self_assessed_at;

    expect($submittedAt)->not->toBeNull()
        ->and((float) $review->external_score)->toBe(96.4)
        ->and($review->external_report_name)->toBe('kpi-october.pdf')
        ->and($review->scores->pluck('self_rating')->filter()->all())->toBe([]);

    Storage::disk('local')->assertExists($review->external_report_path);

    // A stale tab reaching the route again must not replace what HR has
    // already read and scored beside.
    $this->travel(1)->hours();

    $this->actingAs($employee->user)
        ->put(route('kpi-reviews.self-assessment', $review), monthReport('10'))
        ->assertForbidden();

    expect($review->fresh()->self_assessed_at->equalTo($submittedAt))->toBeTrue()
        ->and((float) $review->fresh()->external_score)->toBe(96.4);
});

it('serves the month report to the employee and HR only', function (): void {
    Storage::fake('local');

    [$employee] = employeeWithKpis();
    $review = openReview($employee);

    $this->actingAs($employee->user)
        ->put(route('kpi-reviews.self-assessment', $review), monthReport());

    $reportUrl = route('kpi-reviews.report', $review);

    $this->actingAs($employee->user)
        ->get(route('kpi-reviews.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('reviews.0.external_score', 96.4)
            ->where('reviews.0.external_report_url', $reportUrl),
        );

    $this->actingAs($employee->user)->get($reportUrl)->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');
    $this->actingAs(reviewOfficer())->get($reportUrl)->assertOk();
    $this->actingAs(User::factory()->create())->get($reportUrl)->assertForbidden();
});

it('requires both the PDF report and the final score', function (): void {
    Storage::fake('local');

    [$employee] = employeeWithKpis();
    $review = openReview($employee);

    $this->actingAs($employee->user)
        ->put(route('kpi-reviews.self-assessment', $review), ['external_score' => '96.4'])
        ->assertSessionHasErrors('external_report');

    $this->actingAs($employee->user)
        ->put(route('kpi-reviews.self-assessment', $review), ['external_report' => monthReport()['external_report']])
        ->assertSessionHasErrors('external_score');

    $this->actingAs($employee->user)
        ->put(route('kpi-reviews.self-assessment', $review), [
            'external_score' => '96.4',
            'external_report' => UploadedFile::fake()->create('report.docx', 50, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ])
        ->assertSessionHasErrors('external_report');

    expect($review->fresh()->isSelfAssessed())->toBeFalse();
});

it('never lets HR submit on the employee behalf', function (): void {
    Storage::fake('local');

    [$employee] = employeeWithKpis();
    $review = openReview($employee);

    $this->actingAs(reviewOfficer())
        ->put(route('kpi-reviews.self-assessment', $review), monthReport())
        ->assertForbidden();
});

it('still opens a per-KPI report submitted before reports covered the month', function (): void {
    Storage::fake('local');

    [$employee] = employeeWithKpis();
    $review = openReview($employee);
    $score = $review->scores->first();
    $path = UploadedFile::fake()->create('old.pdf', 50, 'application/pdf')->store('kpi-reports', 'local');
    $score->update(['external_score' => 90, 'external_report_path' => $path, 'external_report_name' => 'old.pdf']);

    $this->actingAs($employee->user)
        ->get(route('kpi-reviews.external-report', [$review, $score]))
        ->assertOk();
});

// --- Scoring and release ---------------------------------------------------

it('saves HR ratings partially, and releases only when all are in', function (): void {
    [$employee] = employeeWithKpis();
    $review = openReview($employee);
    $hr = reviewOfficer();

    $scores = $review->scores;

    // HR scores over more than one sitting; refusing the partial save would
    // lose the rows already filled in.
    $this->actingAs($hr)
        ->put(route('admin.kpi-reviews.update', $review), [
            'overall_remarks' => 'Halfway through.',
            'scores' => [
                ['id' => $scores[0]->id, 'rating' => 4],
                ['id' => $scores[1]->id, 'rating' => null],
                ['id' => $scores[2]->id, 'rating' => null],
            ],
        ])
        ->assertRedirect();

    expect($review->fresh()->isFullyScored())->toBeFalse();

    $this->actingAs($hr)
        ->post(route('admin.kpi-reviews.release', $review))
        ->assertStatus(422);

    expect($review->fresh()->status)->toBe(KpiReviewStatus::Draft);
});

it('stamps the weighted result at release and never moves it again', function (): void {
    [$employee, $position] = employeeWithKpis();
    $review = openReview($employee);
    $hr = reviewOfficer();
    $scores = $review->scores;

    $this->actingAs($hr)
        ->put(route('admin.kpi-reviews.update', $review), [
            'scores' => [
                ['id' => $scores->firstWhere('kpi_name', 'Quality')->id, 'rating' => 4],
                ['id' => $scores->firstWhere('kpi_name', 'Adherence')->id, 'rating' => 5],
                ['id' => $scores->firstWhere('kpi_name', 'CSAT')->id, 'rating' => 3],
            ],
        ]);

    $this->actingAs($hr)
        ->post(route('admin.kpi-reviews.release', $review))
        ->assertRedirect();

    $review->refresh();

    expect((float) $review->overall_score)->toBe(4.1)
        ->and($review->status)->toBe(KpiReviewStatus::Released)
        ->and($review->released_at)->not->toBeNull()
        ->and($review->scored_by)->toBe($hr->id);

    // Reweighting the KPI afterwards must not restate a month already read.
    $position->kpis()->update(['weight' => 90]);

    expect((float) $review->fresh()->overall_score)->toBe(4.1);
});

it('releases without the employee ever self-assessing', function (): void {
    [$employee] = employeeWithKpis();
    $review = openReview($employee);
    scoreEvery($review, 3);

    // A silent employee must not be able to freeze the month.
    $this->actingAs(reviewOfficer())
        ->post(route('admin.kpi-reviews.release', $review))
        ->assertRedirect();

    expect($review->fresh()->status)->toBe(KpiReviewStatus::Released)
        ->and($review->fresh()->self_assessed_at)->toBeNull();
});

it('refuses to release the same review twice', function (): void {
    [$employee] = employeeWithKpis();
    $review = openReview($employee);
    scoreEvery($review, 4);
    $hr = reviewOfficer();

    $this->actingAs($hr)->post(route('admin.kpi-reviews.release', $review))->assertRedirect();
    $this->actingAs($hr)->post(route('admin.kpi-reviews.release', $review))->assertForbidden();
});

it('refuses to rescore a released review', function (): void {
    [$employee] = employeeWithKpis();
    $review = openReview($employee);
    scoreEvery($review, 4);

    $this->actingAs(reviewOfficer())->post(route('admin.kpi-reviews.release', $review));

    $this->actingAs(reviewOfficer())
        ->put(route('admin.kpi-reviews.update', $review), [
            'scores' => [['id' => $review->scores->first()->id, 'rating' => 1]],
        ])
        ->assertForbidden();
});

// --- Acknowledgement -------------------------------------------------------

it('lets the employee acknowledge a released review, once', function (): void {
    [$employee] = employeeWithKpis();
    $review = openReview($employee);
    scoreEvery($review, 4);
    $this->actingAs(reviewOfficer())->post(route('admin.kpi-reviews.release', $review));

    $this->actingAs($employee->user)
        ->post(route('kpi-reviews.acknowledge', $review))
        ->assertRedirect();

    $review->refresh();
    $acknowledgedAt = $review->acknowledged_at;

    expect($acknowledgedAt)->not->toBeNull()
        ->and($review->status)->toBe(KpiReviewStatus::Acknowledged);

    $this->travel(1)->hours();

    $this->actingAs($employee->user)
        ->post(route('kpi-reviews.acknowledge', $review))
        ->assertForbidden();

    expect($review->fresh()->acknowledged_at->equalTo($acknowledgedAt))->toBeTrue();
});

it('cannot acknowledge a review that has not been released', function (): void {
    [$employee] = employeeWithKpis();
    $review = openReview($employee);

    $this->actingAs($employee->user)
        ->post(route('kpi-reviews.acknowledge', $review))
        ->assertForbidden();
});

it('never lets anyone acknowledge on the employee behalf', function (): void {
    [$employee] = employeeWithKpis();
    $review = openReview($employee);
    scoreEvery($review, 4);
    $this->actingAs(reviewOfficer())->post(route('admin.kpi-reviews.release', $review));

    [$other] = employeeWithKpis();

    $this->actingAs(reviewOfficer())
        ->post(route('kpi-reviews.acknowledge', $review))
        ->assertForbidden();

    $this->actingAs($other->user)
        ->post(route('kpi-reviews.acknowledge', $review))
        ->assertForbidden();
});

it('never shows one employee another employee reviews', function (): void {
    [$employee] = employeeWithKpis();
    openReview($employee);

    [$other] = employeeWithKpis();

    $this->actingAs($other->user)
        ->get(route('kpi-reviews.index'))
        ->assertInertia(fn (Assert $page) => $page->has('reviews', 0));
});

// --- Who may reach the admin side -----------------------------------------

it('keeps an admin without HR access out of the review routes', function (): void {
    // "kpi-reviews" is registered in Module::Hr->routeGroups(). Without that
    // an unmapped admin group fails open and Inventory reads everyone's
    // performance.
    $stranger = User::factory()->withModules(['inventory'])->create();
    [$employee] = employeeWithKpis();
    $review = openReview($employee);

    $this->actingAs($stranger)->get(route('admin.kpi-reviews.index'))->assertForbidden();
    $this->actingAs($stranger)->get(route('admin.kpi-reviews.show', $review))->assertForbidden();
    $this->actingAs($stranger)->post(route('admin.kpi-reviews.open'), ['month' => '2026-08'])->assertForbidden();
});

it('keeps staff out of the admin review routes', function (): void {
    [$employee] = employeeWithKpis();

    $this->actingAs($employee->user)
        ->get(route('admin.kpi-reviews.index'))
        ->assertForbidden();
});

// --- The queue -------------------------------------------------------------

it('lists every active employee for the chosen month', function (): void {
    [$employee] = employeeWithKpis();
    openReview($employee, '2026-08');

    $this->actingAs(reviewOfficer())
        ->get(route('admin.kpi-reviews.index', ['month' => '2026-08']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/kpi-reviews/Index')
            ->where('month', '2026-08')
            ->where('monthLabel', 'August 2026')
            ->where('prevMonth', '2026-07')
            ->where('nextMonth', '2026-09')
            ->has('rows', 1)
            ->where('rows.0.review.status', 'draft'),
        );

    // A different month shows the same person with no review yet.
    $this->actingAs(reviewOfficer())
        ->get(route('admin.kpi-reviews.index', ['month' => '2026-09']))
        ->assertInertia(fn (Assert $page) => $page->where('rows.0.review', null));
});

it('falls back to the current month on an unparseable one', function (): void {
    $this->actingAs(reviewOfficer())
        ->get(route('admin.kpi-reviews.index', ['month' => 'not-a-month']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('month', now()->format('Y-m')),
        );
});

// --- Where the reviews surface --------------------------------------------

it('carries the reviews onto the staff record for HR and withholds them otherwise', function (): void {
    [$employee] = employeeWithKpis();
    openReview($employee);

    $this->actingAs(reviewOfficer())
        ->get(route('admin.staff.show', $employee))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('kpiReviews', 1));

    $inventoryAdmin = User::factory()->withModules(['inventory'])->create();

    // Withheld from an admin with no HR access rather than merely hidden.
    $this->actingAs($inventoryAdmin)
        ->get(route('admin.staff.show', $employee))
        ->assertForbidden();
});

it('shows the employee their own reviews on their 201 File', function (): void {
    [$employee] = employeeWithKpis();
    openReview($employee);

    $this->actingAs($employee->user)
        ->get(route('my.pds.show'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('kpiReviews', 1));
});

it('counts what the employee owes for the sidebar badge', function (): void {
    [$employee] = employeeWithKpis();
    $draft = openReview($employee, '2026-08');
    $released = openReview($employee, '2026-09');
    scoreEvery($released, 4);
    $this->actingAs(reviewOfficer())->post(route('admin.kpi-reviews.release', $released));

    // One self-assessment outstanding, one release unacknowledged.
    $this->actingAs($employee->user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('kpiReviewsAwaitingMe', 2));

    $draft->markSelfAssessed();
    $released->acknowledge();

    $this->actingAs($employee->user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('kpiReviewsAwaitingMe', 0));
});

it('lists and shows employees by uppercase legal name, A to Z', function (): void {
    [$zamora] = employeeWithKpis();
    $zamora->pds()->create(['surname' => 'Zamora', 'first_name' => 'Ana', 'middle_name' => 'Reyes']);
    [$delaCruz] = employeeWithKpis();
    $delaCruz->pds()->create(['surname' => 'Dela Cruz', 'first_name' => 'Juan', 'middle_name' => 'Santos', 'name_extension' => 'Jr']);
    $review = openReview($zamora);

    $this->actingAs(reviewOfficer())
        ->get(route('admin.kpi-reviews.index', ['month' => $review->period->format('Y-m')]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('rows.0.name', 'DELA CRUZ, JUAN SANTOS JR')
            ->where('rows.1.name', 'ZAMORA, ANA REYES'));

    $this->get(route('admin.kpi-reviews.show', $review))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('employee.name', 'ZAMORA, ANA REYES'));
});
