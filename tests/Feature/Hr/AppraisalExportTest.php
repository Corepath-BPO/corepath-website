<?php

use App\Enums\EmploymentStatus;
use App\Models\Employee;
use App\Models\PerformanceEvaluation;
use App\Models\User;
use App\Support\AppraisalForm;
use App\Support\AppraisalSpreadsheet;
use App\Support\EvaluationOpener;
use Database\Seeders\CompetencySeeder as Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

uses(RefreshDatabase::class);

/**
 * The appraisal as COS's review form, downloaded as PDF or Excel. Both read
 * AppraisalForm, so the figures are pinned there and the files are checked
 * for arriving at all, to the right people.
 */
function exportableAppraisal(): PerformanceEvaluation
{
    test()->seed(Seeder::class);

    $employee = Employee::factory()->create(['employment_status' => EmploymentStatus::Active]);
    $evaluation = EvaluationOpener::open($employee, Carbon::parse('2026-01-01'));

    // The sample form's supervisor ratings, by name: 35 of 45.
    $ratings = [
        'Reliability First' => [2, 5], 'Ownership & Accountability' => [4, 3], 'Adaptability' => [5, 3],
        'Client-Orientation' => [5, 3], 'Leadership' => [4, 3], 'Continuous Improvement' => [3, 4],
        'Collaboration' => [4, 4], 'Problem-Solving' => [3, 2], 'Communication' => [5, 2],
    ];

    foreach ($evaluation->evaluationCompetencies as $row) {
        [$rating, $development] = $ratings[$row->competency_name];
        $row->update(['rating' => $rating, 'development_rating' => $development]);
    }

    return $evaluation->fresh();
}

it('lays a draft out as the form, with the figures release would stamp', function (): void {
    $form = AppraisalForm::for(exportableAppraisal());

    $reliability = collect($form['groups'][0]['competencies'])->firstWhere('name', 'Reliability First');

    expect($form['is_draft'])->toBeTrue()
        ->and(array_column($form['groups'], 'name'))->toBe([
            'Professional Accountability', 'Organizational Contribution', 'Workplace Effectiveness',
        ])
        // 2 of 5 reads 0.4, and level 5 is the form's "Creates accountability".
        ->and($reliability['score'])->toBe(0.4)
        ->and($reliability['development_level'])->toBe('Creates accountability')
        ->and($reliability['markers'])->toContain('Consistently meets KPIs')
        // No KPI months released, so the supervisor's 77.78% is the whole result.
        ->and($form['competency']['percent'])->toBe(77.78)
        ->and($form['overall']['percent'])->toBe(77.78)
        ->and($form['development']['supervisor_average'])->toBe(3.22)
        ->and($form['development']['supervisor_level'])->toBe('Advanced')
        ->and($form['kpi']['quarters'][1]['months'][2]['month'])->toBe('June')
        ->and($form['year']['halves'][0]['overall_percent'])->toBe(77.78);
});

it('downloads the appraisal as a PDF and as an Excel workbook for HR', function (): void {
    $evaluation = exportableAppraisal();
    $hr = User::factory()->withModules(['hr'])->create();

    $this->actingAs($hr)
        ->get(route('admin.performance-evaluations.pdf', $evaluation))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    $excel = $this->actingAs($hr)->get(route('admin.performance-evaluations.excel', $evaluation));

    $excel->assertOk()
        ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    expect($excel->headers->get('Content-Disposition'))->toContain('.xlsx');
});

it('writes the figures into the workbook as numbers', function (): void {
    $sheet = AppraisalSpreadsheet::workbook(AppraisalForm::for(exportableAppraisal()))->getActiveSheet();

    $values = collect($sheet->toArray(null, false, false, true))
        ->flatMap(fn (array $row): array => array_values(array_filter($row, fn ($value): bool => $value !== null)));

    // 77.78% as a fraction with a percent format, so Excel can work with it.
    expect($values)->toContain(0.7778)
        ->and($values)->toContain('Advanced')
        ->and($values)->toContain('Creates accountability (5)');
});

it('writes typed text into the workbook as text, never as a formula', function (): void {
    $evaluation = exportableAppraisal();
    $evaluation->update(['self_remarks' => '=HYPERLINK("https://example.test","Open")']);

    $sheet = AppraisalSpreadsheet::workbook(AppraisalForm::for($evaluation))->getActiveSheet();

    $cell = collect($sheet->getCoordinates())
        ->map(fn (string $coordinate) => $sheet->getCell($coordinate))
        ->first(fn ($cell): bool => str_starts_with((string) $cell->getValue(), '=HYPERLINK'));

    expect($cell)->not->toBeNull()
        ->and($cell->getDataType())->toBe(DataType::TYPE_STRING);
});

it('keeps the export to the people who can open the appraisal', function (): void {
    $evaluation = exportableAppraisal();

    $this->actingAs($evaluation->employee->user)
        ->get(route('admin.performance-evaluations.excel', $evaluation))
        ->assertForbidden();
});
