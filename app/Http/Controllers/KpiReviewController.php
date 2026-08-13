<?php

namespace App\Http\Controllers;

use App\Http\Requests\SubmitKpiSelfAssessmentRequest;
use App\Models\KpiReview;
use App\Support\KpiReviewPayload;
use App\Support\KpiScoring;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * The employee's own KPI reviews.
 *
 * They reach a review while it is still a draft, because that is where they
 * rate themselves -- but the payload withholds HR's ratings until release.
 * See App\Support\KpiReviewPayload, which is the one place that rule lives.
 */
class KpiReviewController extends Controller
{
    public function index(Request $request): Response
    {
        $employee = $request->user()->employee;

        abort_if($employee === null, SymfonyResponse::HTTP_NOT_FOUND);

        $reviews = KpiReviewPayload::forEmployee($employee, false);

        return Inertia::render('kpi-reviews/Index', [
            'reviews' => $reviews,
            // What they owe: a self-assessment not yet submitted, or a
            // released review not yet confirmed read.
            'awaitingSelfAssessment' => collect($reviews)
                ->filter(fn (array $review): bool => $review['status'] === 'draft' && ! $review['is_self_assessed'])
                ->count(),
            'awaitingAcknowledgement' => collect($reviews)
                ->filter(fn (array $review): bool => $review['status'] === 'released' && ! $review['is_acknowledged'])
                ->count(),
            'ratingOptions' => KpiScoring::ratingOptions(),
        ]);
    }

    /**
     * Record the employee's own rating of the month.
     */
    public function selfAssess(SubmitKpiSelfAssessmentRequest $request, KpiReview $review): RedirectResponse
    {
        // Submitted once. The form disappears afterwards, but a stale tab
        // still reaches this route, and a second submission would overwrite
        // the opinion HR has already read and scored beside.
        abort_unless($review->isDraft() && ! $review->isSelfAssessed(), 403);

        DB::transaction(function () use ($request, $review): void {
            $rows = $review->scores()->get()->keyBy('id');

            foreach ($request->validated('scores') as $submitted) {
                $score = $rows->get($submitted['id']);

                // Rows are addressed by id, so confirm each belongs to this
                // review before writing to it.
                if ($score === null) {
                    continue;
                }

                $score->update([
                    'self_rating' => $submitted['self_rating'],
                    'self_remarks' => $submitted['self_remarks'] ?? null,
                ]);
            }

            $review->update(['self_remarks' => $request->validated('self_remarks')]);
            $review->markSelfAssessed();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Self-assessment submitted.')]);

        return back();
    }

    public function acknowledge(KpiReview $review): RedirectResponse
    {
        $this->authorize('acknowledge', $review);

        $review->acknowledge();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Review acknowledged.')]);

        return back();
    }
}
