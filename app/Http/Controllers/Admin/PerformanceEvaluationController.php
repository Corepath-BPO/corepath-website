<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EmploymentStatus;
use App\Enums\EvaluationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEvaluationRatingsRequest;
use App\Models\Competency;
use App\Models\Employee;
use App\Models\PerformanceEvaluation;
use App\Support\AppraisalForm;
use App\Support\AppraisalSpreadsheet;
use App\Support\EvaluationOpener;
use App\Support\EvaluationPayload;
use App\Support\EvaluationScoring;
use App\Support\KpiScoring;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * HR's side of the semi-annual appraisal.
 *
 * Every action authorises through App\Policies\PerformanceEvaluationPolicy.
 * Route-level module access already keeps non-HR admins out -- these routes
 * are named under "performance-evaluations", which Module::Hr claims -- and
 * the policy checks keep it true if they are ever mounted somewhere else.
 */
class PerformanceEvaluationController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('create', PerformanceEvaluation::class);

        $period = $this->resolvePeriod($request->query('period'));

        $evaluations = PerformanceEvaluation::query()
            ->whereDate('period', $period->toDateString())
            ->with(['evaluationCompetencies', 'evaluatedBy:id,name'])
            ->get()
            ->keyBy('employee_id');

        $employees = Employee::query()
            ->where('employment_status', EmploymentStatus::Active)
            ->with(['user:id,name,photo_path', 'position:id,title', 'pds:id,employee_id,surname,first_name,middle_name,name_extension'])
            ->get()
            ->sortBy(fn (Employee $employee): string => $employee->displayName(), SORT_NATURAL)
            ->values();

        return Inertia::render('admin/performance-evaluations/Index', [
            'period' => $this->periodKey($period),
            'periodLabel' => EvaluationScoring::periodLabel($period),
            'prevPeriod' => $this->periodKey($period->copy()->subMonths(6)),
            'nextPeriod' => $this->periodKey($period->copy()->addMonths(6)),
            'rows' => $employees
                ->map(function (Employee $employee) use ($evaluations): array {
                    $evaluation = $evaluations->get($employee->id);

                    return [
                        'employee_id' => $employee->id,
                        'name' => $employee->displayName(),
                        'photo' => $employee->user?->photo_path,
                        'position_title' => $employee->position?->title,
                        'evaluation' => $evaluation === null
                            ? null
                            : EvaluationPayload::for($evaluation, true),
                    ];
                })
                ->values(),
            // Stated rather than left as a silent absence: with no
            // competencies defined, pressing "open" would appear to do nothing.
            'competencyCount' => Competency::count(),
        ]);
    }

    public function show(PerformanceEvaluation $evaluation): Response
    {
        $this->authorize('view', $evaluation);

        $evaluation->load([
            'evaluationCompetencies',
            'employee.user:id,name,photo_path',
            'employee.position:id,title',
            'employee.pds:id,employee_id,surname,first_name,middle_name,name_extension',
        ]);

        // A draft shows the months live, so HR sees what the appraisal will
        // average before they commit to it. Release freezes them onto the row.
        $breakdown = $evaluation->isDraft()
            ? EvaluationScoring::kpiBreakdownFor($evaluation->employee, $evaluation->period)
            : ($evaluation->kpi_breakdown ?? []);

        $payload = EvaluationPayload::for($evaluation, true);

        return Inertia::render('admin/performance-evaluations/Show', [
            'evaluation' => [
                ...$payload,
                'kpi_breakdown' => EvaluationPayload::months($breakdown),
                'kpi_percent' => $evaluation->isDraft()
                    ? EvaluationScoring::kpiPercent($breakdown)
                    : $payload['kpi_percent'],
            ],
            'employee' => [
                'id' => $evaluation->employee->id,
                'name' => $evaluation->employee->displayName(),
                'photo' => $evaluation->employee->user?->photo_path,
                'position_title' => $evaluation->employee->position?->title,
            ],
            'ratingOptions' => KpiScoring::ratingOptions(),
            'recommendationOptions' => EvaluationScoring::recommendationOptions(),
            // A released appraisal shows the split it was stamped with; a
            // draft, the split it will be released on.
            'weights' => $evaluation->isDraft()
                ? [
                    'kpi' => (float) config('performance.kpi_weight', 75),
                    'competency' => (float) config('performance.competency_weight', 25),
                ]
                : [
                    'kpi' => (float) $evaluation->kpi_weight,
                    'competency' => (float) $evaluation->competency_weight,
                ],
            // The thresholds, so the live result on the page names its band
            // from the same table the server stamps it with.
            'bands' => EvaluationScoring::bands(),
            'professionalLevels' => array_values(EvaluationScoring::professionalLevels()),
        ]);
    }

    /**
     * The appraisal as COS's review form, on paper. A draft prints marked as
     * one, with the figures release would stamp today.
     */
    public function pdf(PerformanceEvaluation $evaluation): HttpResponse
    {
        $this->authorize('view', $evaluation);

        return Pdf::loadView('reports.appraisal', ['form' => AppraisalForm::for($evaluation)])
            ->setPaper('a4', 'landscape')
            ->download(AppraisalForm::fileName($evaluation).'.pdf');
    }

    /**
     * The same appraisal as an Excel workbook.
     */
    public function excel(PerformanceEvaluation $evaluation): StreamedResponse
    {
        $this->authorize('view', $evaluation);

        return AppraisalSpreadsheet::download($evaluation);
    }

    /**
     * Open the half for everyone still employed.
     */
    public function open(Request $request): RedirectResponse
    {
        $this->authorize('create', PerformanceEvaluation::class);

        $period = $this->resolvePeriod($request->input('period'));

        $result = EvaluationOpener::openHalf($period);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $result['opened'] === 0
                ? __('Every eligible employee already has an appraisal for :period.', [
                    'period' => EvaluationScoring::periodLabel($period),
                ])
                : __(':count appraisal(s) opened for :period.', [
                    'count' => $result['opened'],
                    'period' => EvaluationScoring::periodLabel($period),
                ]),
        ]);

        return to_route('admin.performance-evaluations.index', ['period' => $this->periodKey($period)]);
    }

    /**
     * Save HR's ratings and written outcome. Partial saves are allowed;
     * release is where completeness is enforced.
     */
    public function update(StoreEvaluationRatingsRequest $request, PerformanceEvaluation $evaluation): RedirectResponse
    {
        DB::transaction(function () use ($request, $evaluation): void {
            $rows = $evaluation->evaluationCompetencies()->get()->keyBy('id');

            foreach ($request->validated('competencies') as $submitted) {
                $row = $rows->get($submitted['id']);

                // Rows are addressed by id, so confirm each belongs to this
                // appraisal -- otherwise an id from somebody else's could be
                // written through this route.
                if ($row === null) {
                    continue;
                }

                $row->update([
                    'rating' => $submitted['rating'] ?? null,
                    'remarks' => $submitted['remarks'] ?? null,
                    'development_rating' => $submitted['development_rating'] ?? null,
                ]);
            }

            $evaluation->update([
                'overall_remarks' => $request->validated('overall_remarks'),
                'development_notes' => $request->validated('development_notes'),
                'training_needs' => $request->validated('training_needs'),
                'recommendation' => $request->validated('recommendation'),
                'evaluated_by' => $request->user()->id,
            ]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Appraisal saved.')]);

        return back();
    }

    /**
     * Show the employee the appraisal, freezing every figure onto the row.
     */
    public function release(Request $request, PerformanceEvaluation $evaluation): RedirectResponse
    {
        $this->authorize('release', $evaluation);

        // Only a draft can be released. The button disappears once it has
        // been, but a double-submit or a stale tab still reaches this route,
        // and releasing twice would restamp an appraisal somebody has already
        // read and acknowledged.
        abort_unless($evaluation->isDraft(), 403);

        $evaluation->load('evaluationCompetencies');

        abort_unless(
            $evaluation->isFullyRated(),
            422,
            'Every competency needs a rating before this can be released.'
        );

        // Every figure is stamped together, weights included. Reading any of
        // them back off config or off the live KPI reviews would let an edit
        // made next year restate an appraisal already signed.
        $evaluation->update([
            ...EvaluationScoring::stampFor($evaluation),
            'status' => EvaluationStatus::Released,
            'evaluated_by' => $request->user()->id,
        ]);

        $evaluation->forceFill(['released_at' => now()])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Appraisal released to the employee.')]);

        return back();
    }

    public function destroy(PerformanceEvaluation $evaluation): RedirectResponse
    {
        $this->authorize('delete', $evaluation);

        $period = $evaluation->periodKey();

        $evaluation->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Appraisal deleted.')]);

        return to_route('admin.performance-evaluations.index', ['period' => $period]);
    }

    /**
     * One employee's appraisal history, for the staff record.
     *
     * @return list<array<string, mixed>>
     */
    public static function forEmployee(Employee $employee): array
    {
        return EvaluationPayload::forEmployee($employee, true);
    }

    /**
     * The half being worked on, from a "2026-1" query string.
     *
     * A bad value falls back to the current half rather than throwing at
     * somebody browsing.
     */
    private function resolvePeriod(mixed $period): Carbon
    {
        $today = Carbon::today();

        if (! is_string($period) || ! preg_match('/^(\d{4})-([12])$/', $period, $matches)) {
            return $today->copy()->setMonth($today->month <= 6 ? 1 : 7)->startOfMonth();
        }

        return Carbon::create((int) $matches[1], $matches[2] === '2' ? 7 : 1, 1)->startOfDay();
    }

    /**
     * The machine form used on the query string, e.g. "2026-1".
     */
    private function periodKey(Carbon $period): string
    {
        return $period->year.'-'.($period->month >= 7 ? 2 : 1);
    }
}
