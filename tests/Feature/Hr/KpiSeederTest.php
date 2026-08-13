<?php

use App\Enums\EmploymentStatus;
use App\Enums\KpiReviewStatus;
use App\Models\Employee;
use App\Models\Kpi;
use App\Models\KpiReview;
use App\Models\Position;
use App\Models\User;
use Database\Seeders\HrSeeder;
use Database\Seeders\KpiReviewSeeder;
use Database\Seeders\KpiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('every seeded position gets a scorecard that totals 100%', function () {
    $this->seed(HrSeeder::class);
    $this->seed(KpiSeeder::class);

    $positions = Position::query()->with('kpis')->get();

    expect($positions)->not->toBeEmpty();

    // A partial set would leave most demo staff with nothing to be reviewed
    // against and the queue mostly empty.
    foreach ($positions as $position) {
        expect($position->kpis)->not->toBeEmpty("{$position->title} has no KPIs");

        $total = $position->kpis->sum(fn (Kpi $kpi): float => (float) $kpi->weight);

        expect($total)->toBe(100.0, "{$position->title} weights total {$total}, not 100");
    }
});

test('every seeded KPI carries a target and a description', function () {
    $this->seed(HrSeeder::class);
    $this->seed(KpiSeeder::class);

    // A KPI with no target is not something anyone can be scored against, and
    // the sample is what the screens are judged on.
    expect(Kpi::query()->whereNull('target')->count())->toBe(0)
        ->and(Kpi::query()->whereNull('description')->count())->toBe(0);
});

test('the sample reviews cover every state the screens have to render', function () {
    $this->seed(HrSeeder::class);
    $this->seed(KpiSeeder::class);

    $position = Position::query()->where('title', 'Customer Support Specialist')->sole();

    // Six employees, so the seeder's rating walk covers the full band range.
    Employee::factory()->count(6)->create([
        'position_id' => $position->id,
        'employment_status' => EmploymentStatus::Active,
    ]);

    $this->seed(KpiReviewSeeder::class);

    expect(KpiReview::query()->pluck('status')->unique()->values()->all())
        ->toEqualCanonicalizing(KpiReviewStatus::cases());

    // Something waiting on the employee, so the prompts and the sidebar badge
    // are visible the first time the pages are opened.
    expect(
        KpiReview::query()
            ->where('status', KpiReviewStatus::Released)
            ->whereNull('acknowledged_at')
            ->count()
    )->toBeGreaterThan(0);

    expect(
        KpiReview::query()
            ->where('status', KpiReviewStatus::Draft)
            ->whereNull('self_assessed_at')
            ->count()
    )->toBeGreaterThan(0);
});

test('every released sample review carries a result within the scale', function () {
    $this->seed(HrSeeder::class);
    $this->seed(KpiSeeder::class);

    Employee::factory()->count(3)->create([
        'position_id' => Position::query()->where('title', 'QA Analyst')->sole()->id,
        'employment_status' => EmploymentStatus::Active,
    ]);

    $this->seed(KpiReviewSeeder::class);

    $released = KpiReview::query()->whereNotNull('released_at')->get();

    expect($released)->not->toBeEmpty();

    foreach ($released as $review) {
        expect((float) $review->overall_score)->toBeGreaterThanOrEqual(1.0)
            ->and((float) $review->overall_score)->toBeLessThanOrEqual(5.0)
            ->and($review->isFullyScored())->toBeTrue();
    }
});

test('the seeders leave existing data alone', function () {
    $this->seed(HrSeeder::class);
    $this->seed(KpiSeeder::class);

    Employee::factory()->create([
        'position_id' => Position::query()->where('title', 'Recruiter')->sole()->id,
        'employment_status' => EmploymentStatus::Active,
    ]);

    $this->seed(KpiReviewSeeder::class);

    $kpis = Kpi::count();
    $reviews = KpiReview::count();

    // Re-running a seeder must not double the sample.
    $this->seed(KpiSeeder::class);
    $this->seed(KpiReviewSeeder::class);

    expect(Kpi::count())->toBe($kpis)
        ->and(KpiReview::count())->toBe($reviews);
});

test('the sample is attributed to an HR admin when there is one', function () {
    $hr = User::factory()->withModules(['hr'])->create();

    $this->seed(HrSeeder::class);
    $this->seed(KpiSeeder::class);

    expect(Kpi::query()->whereNull('created_by')->count())->toBe(0)
        ->and(Kpi::first()->created_by)->toBe($hr->id);
});
