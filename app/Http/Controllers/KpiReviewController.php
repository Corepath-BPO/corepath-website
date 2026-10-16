<?php

namespace App\Http\Controllers;

use App\Http\Requests\SubmitKpiSelfAssessmentRequest;
use App\Models\KpiReview;
use App\Models\KpiScore;
use App\Support\KpiReviewPayload;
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
        ]);
    }

    /**
     * Record the employee's submission for the month: the external app's
     * report and the final score it shows.
     */
    public function selfAssess(SubmitKpiSelfAssessmentRequest $request, KpiReview $review): RedirectResponse
    {
        // Submitted once. The form disappears afterwards, but a stale tab
        // still reaches this route, and a second submission would overwrite
        // the opinion HR has already read and scored beside.
        abort_unless($review->isDraft() && ! $review->isSelfAssessed(), 403);

        $report = $request->file('external_report');

        DB::transaction(function () use ($request, $review, $report): void {
            $review->update([
                'external_score' => $request->validated('external_score'),
                // Private disk: how somebody was measured is a personal record.
                'external_report_path' => $report->store('kpi-reports', 'local'),
                'external_report_name' => $report->getClientOriginalName(),
            ]);
            $review->markSelfAssessed();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Report submitted.')]);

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
