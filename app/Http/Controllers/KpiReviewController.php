<?php

namespace App\Http\Controllers;

use App\Http\Requests\SubmitKpiSelfAssessmentRequest;
use App\Models\KpiReview;
use App\Models\KpiScore;
use App\Support\KpiReviewPayload;
use App\Support\KpiScoring;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
     * Record the employee's side of the month: a rating for each KPI, or an
     * external app's report covering all of them with its final score.
     */
    public function selfAssess(SubmitKpiSelfAssessmentRequest $request, KpiReview $review): RedirectResponse
    {
        // Submitted once. The form disappears afterwards, but a stale tab
        // still reaches this route, and a second submission would overwrite
        // the opinion HR has already read and scored beside.
        abort_unless($review->isDraft() && ! $review->isSelfAssessed(), 403);

        $report = $request->file('external_report');

        DB::transaction(function () use ($request, $review, $report): void {
            // Either path, never both: a report scores the month, so ratings
            // sent beside it would be a second, competing answer.
            if ($report === null) {
                $rows = $review->scores()->get()->keyBy('id');

                foreach ($request->validated('scores') as $submitted) {
                    // Rows are addressed by id, so confirm each belongs to
                    // this review before writing to it.
                    $rows->get($submitted['id'])?->update([
                        'self_rating' => $submitted['self_rating'],
                        'self_remarks' => $submitted['self_remarks'] ?? null,
                    ]);
                }
            }

            $review->update([
                'self_remarks' => $request->validated('self_remarks'),
                'external_score' => $report === null ? null : $request->validated('external_score'),
                // Private disk: how somebody was measured is a personal record.
                'external_report_path' => $report?->store('kpi-reports', 'local'),
                'external_report_name' => $report?->getClientOriginalName(),
            ]);
            $review->markSelfAssessed();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Self-assessment submitted.')]);

        return back();
    }

    /**
     * The external app's report behind the month's total score.
     *
     * Same door rules as the per-KPI reports below: the review policy decides
     * who reads it, and it is a PDF, so it is safe to open in place.
     */
    public function report(KpiReview $review): StreamedResponse
    {
        $this->authorize('view', $review);

        abort_unless($review->hasExternalReport(), SymfonyResponse::HTTP_NOT_FOUND);
        abort_unless(Storage::disk('local')->exists($review->external_report_path), SymfonyResponse::HTTP_NOT_FOUND);

        return Storage::disk('local')->response(
            $review->external_report_path,
            $review->external_report_name,
            [
                'Content-Type' => 'application/pdf',
                'X-Content-Type-Options' => 'nosniff',
            ],
        );
    }

    /**
     * The external app's report behind a single KPI's score -- how reports
     * were submitted before they covered the whole month. Kept so those
     * still open.
     *
     * The one door for these files, used by HR's scoring page as well as the
     * employee's own, so the review policy is the single idea of who may read
     * them. PDFs only, so it is safe to open in place.
     */
    public function externalReport(KpiReview $review, KpiScore $score): StreamedResponse
    {
        $this->authorize('view', $review);

        abort_unless($score->kpi_review_id === $review->id, SymfonyResponse::HTTP_NOT_FOUND);
        abort_unless($score->hasExternalReport(), SymfonyResponse::HTTP_NOT_FOUND);
        abort_unless(Storage::disk('local')->exists($score->external_report_path), SymfonyResponse::HTTP_NOT_FOUND);

        return Storage::disk('local')->response(
            $score->external_report_path,
            $score->external_report_name,
            [
                'Content-Type' => 'application/pdf',
                'X-Content-Type-Options' => 'nosniff',
            ],
        );
    }

    public function acknowledge(KpiReview $review): RedirectResponse
    {
        $this->authorize('acknowledge', $review);

        $review->acknowledge();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Review acknowledged.')]);

        return back();
    }
}
