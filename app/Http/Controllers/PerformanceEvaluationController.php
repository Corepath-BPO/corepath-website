<?php

namespace App\Http\Controllers;

use App\Http\Requests\SubmitEvaluationSelfAssessmentRequest;
use App\Models\PerformanceEvaluation;
use App\Support\EvaluationPayload;
use App\Support\EvaluationScoring;
use App\Support\KpiScoring;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * The employee's own performance appraisals.
 *
 * They reach an appraisal while it is still a draft, because that is where
 * they rate themselves -- but the payload withholds HR's ratings, the scores
 * and the recommendation until release. See App\Support\EvaluationPayload,
 * which is the one place that rule lives.
 */
class PerformanceEvaluationController extends Controller
{
    public function index(Request $request): Response
    {
        $employee = $request->user()->employee;

        abort_if($employee === null, SymfonyResponse::HTTP_NOT_FOUND);

        $evaluations = EvaluationPayload::forEmployee($employee, false);

        return Inertia::render('performance-evaluations/Index', [
            'evaluations' => $evaluations,
            'awaitingSelfAssessment' => collect($evaluations)
                ->filter(fn (array $row): bool => $row['status'] === 'draft' && ! $row['is_self_assessed'])
                ->count(),
            'awaitingAcknowledgement' => collect($evaluations)
                ->filter(fn (array $row): bool => $row['status'] === 'released' && ! $row['is_acknowledged'])
                ->count(),
            'ratingOptions' => KpiScoring::ratingOptions(),
            'professionalLevels' => array_values(EvaluationScoring::professionalLevels()),
        ]);
    }

    /**
     * Record the employee's own rating of the half.
     */
    public function selfAssess(SubmitEvaluationSelfAssessmentRequest $request, PerformanceEvaluation $evaluation): RedirectResponse
    {
        // Submitted once. The form disappears afterwards, but a stale tab
        // still reaches this route, and a second submission would overwrite
        // the opinion HR has already read and rated beside.
        abort_unless($evaluation->isDraft() && ! $evaluation->isSelfAssessed(), 403);

        DB::transaction(function () use ($request, $evaluation): void {
            $rows = $evaluation->evaluationCompetencies()->get()->keyBy('id');

            foreach ($request->validated('competencies') as $submitted) {
                $row = $rows->get($submitted['id']);

                // Rows are addressed by id, so confirm each belongs to this
                // appraisal before writing to it.
                if ($row === null) {
                    continue;
                }

                $row->update([
                    'self_rating' => $submitted['self_rating'],
                    'self_remarks' => $submitted['self_remarks'] ?? null,
                    'development_self_rating' => $submitted['development_self_rating'],
                ]);
            }

            $evaluation->update(['self_remarks' => $request->validated('self_remarks')]);
            $evaluation->markSelfAssessed();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Self-assessment submitted.')]);

        return back();
    }

    public function acknowledge(PerformanceEvaluation $evaluation): RedirectResponse
    {
        $this->authorize('acknowledge', $evaluation);

        $evaluation->acknowledge();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Appraisal acknowledged.')]);

        return back();
    }
}
