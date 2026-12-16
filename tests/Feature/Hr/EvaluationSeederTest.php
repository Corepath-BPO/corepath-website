<?php

use App\Enums\EmploymentStatus;
use App\Enums\EvaluationStatus;
use App\Models\Competency;
use App\Models\Employee;
use App\Models\PerformanceEvaluation;
use App\Models\User;
use Database\Seeders\CompetencySeeder;
use Database\Seeders\PerformanceEvaluationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the seeded competency set totals 100%', function () {
    $this->seed(CompetencySeeder::class);

    $competencies = Competency::all();

    expect($competencies)->not->toBeEmpty()
        ->and($competencies->sum(fn (Competency $row): float => (float) $row->weight))->toBe(100.0);
});

test('the seeded competencies are the nine on the COS review form, each fully described', function () {
    $this->seed(CompetencySeeder::class);

    expect(Competency::pluck('name')->all())->toBe([
        'Reliability First',
        'Ownership & Accountability',
        'Communication',
        'Client-Orientation',
        'Problem-Solving',
        'Continuous Improvement',
        'Collaboration',
        'Adaptability',
        'Leadership',
    ]);

    foreach (Competency::all() as $competency) {
        expect($competency->levels)->toHaveCount(5)
            ->and($competency->indicators)->not->toBeEmpty();
    }
});

test('the sample appraisals cover every state the screens have to render', function () {
    $this->seed(CompetencySeeder::class);

    // Six employees, so the seeder's rating walk covers the full band range
    // and its every-third-person acknowledgement rule leaves some open.
    Employee::factory()->count(6)->create(['employment_status' => EmploymentStatus::Active]);

    $this->seed(PerformanceEvaluationSeeder::class);

    expect(PerformanceEvaluation::query()->pluck('status')->unique()->values()->all())
        ->toEqualCanonicalizing(EvaluationStatus::cases());

    // Something waiting on the employee, so the prompts and the sidebar badge
    // are visible the first time the pages are opened.
    expect(
        PerformanceEvaluation::query()
            ->where('status', EvaluationStatus::Released)
            ->whereNull('acknowledged_at')
            ->count()
    )->toBeGreaterThan(0);

    expect(
        PerformanceEvaluation::query()
            ->where('status', EvaluationStatus::Draft)
            ->whereNull('self_assessed_at')
            ->count()
    )->toBeGreaterThan(0);
});

test('every released sample appraisal carries a result within the scale and a recommendation', function () {
    $this->seed(CompetencySeeder::class);
    Employee::factory()->count(3)->create(['employment_status' => EmploymentStatus::Active]);
    $this->seed(PerformanceEvaluationSeeder::class);

    $released = PerformanceEvaluation::query()->whereNotNull('released_at')->get();

    expect($released)->not->toBeEmpty();

    foreach ($released as $evaluation) {
        expect((float) $evaluation->overall_percent)->toBeGreaterThanOrEqual(20.0)
            ->and((float) $evaluation->overall_percent)->toBeLessThanOrEqual(100.0)
            ->and($evaluation->recommendation)->not->toBeNull()
            ->and($evaluation->isFullyRated())->toBeTrue();
    }
});

test('the seeders leave existing data alone', function () {
    $this->seed(CompetencySeeder::class);
    Employee::factory()->create(['employment_status' => EmploymentStatus::Active]);
    $this->seed(PerformanceEvaluationSeeder::class);

    $competencies = Competency::count();
    $evaluations = PerformanceEvaluation::count();

    $this->seed(CompetencySeeder::class);
    $this->seed(PerformanceEvaluationSeeder::class);

    expect(Competency::count())->toBe($competencies)
        ->and(PerformanceEvaluation::count())->toBe($evaluations);
});

test('the sample is attributed to an HR admin when there is one', function () {
    $hr = User::factory()->withModules(['hr'])->create();

    $this->seed(CompetencySeeder::class);

    expect(Competency::query()->whereNull('created_by')->count())->toBe(0)
        ->and(Competency::first()->created_by)->toBe($hr->id);
});
