<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EmploymentStatus;
use App\Enums\KpiReviewStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreKpiScoresRequest;
use App\Models\Employee;
use App\Models\KpiReview;
use App\Support\KpiReviewOpener;
use App\Support\KpiReviewPayload;
use App\Support\KpiScoring;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

/**
 * HR's side of the monthly KPI review.
 *
 * Every action authorises through App\Policies\KpiReviewPolicy. Route-level
 * module access already keeps non-HR admins out -- these routes are named
 * under "kpi-reviews", which Module::Hr claims -- and the policy checks keep
 * it true if they are ever mounted somewhere else.
 */
class KpiReviewController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('create', KpiReview::class);

        $period = $this->resolvePeriod($request->query('month'));

        $reviews = KpiReview::query()
            ->whereDate('period', $period->toDateString())
            ->with(['scores', 'employee.user:id,name,photo_path'])
            ->get()
            ->keyBy('employee_id');

        $employees = Employee::query()
            ->where('employment_status', EmploymentStatus::Active)
            ->with(['user:id,name,photo_path', 'position:id,title', 'pds:id,employee_id,surname,first_name,middle_name,name_extension'])
            ->get()
            ->sortBy(fn (Employee $employee): string => $employee->displayName(), SORT_NATURAL)
            ->values();

        return Inertia::render('admin/kpi-reviews/Index', [
            'month' => $period->format('Y-m'),
            'monthLabel' => $period->format('F Y'),
            'prevMonth' => $period->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $period->copy()->addMonth()->format('Y-m'),
            'rows' => $employees
                ->map(function (Employee $employee) use ($reviews): array {
                    $review = $reviews->get($employee->id);

                    return [
                        'employee_id' => $employee->id,
                        'name' => $employee->displayName(),
                        'photo' => $employee->user?->photo_path,
                        'position_title' => $employee->position?->title,
                        'review' => $review === null
                            ? null
                            : KpiReviewPayload::for($review, true),
                    ];
                })
                ->values(),
            // Stated rather than left as a silent absence: a queue that simply
            // omits people reads as though the month were finished.
            'withoutKpis' => KpiReviewOpener::countWithoutKpis(),
        ]);
    }

    public function show(KpiReview $review): Response
    {
        $this->authorize('view', $review);

        $review->load(['scores', 'employee.user:id,name,photo_path', 'employee.position:id,title', 'employee.pds:id,employee_id,surname,first_name,middle_name,name_extension']);

        return Inertia::render('admin/kpi-reviews/Show', [
            'review' => KpiReviewPayload::for($review, true),
            'employee' => [
                'id' => $review->employee->id,
                'name' => $review->employee->displayName(),
                'photo' => $review->employee->user?->photo_path,
                'position_title' => $review->employee->position?->title,
            ],
            'ratingOptions' => KpiScoring::ratingOptions(),
        ]);
    }

    /**
     * Open the month for everyone who has KPIs to be reviewed against.
     */
    public function open(Request $request): RedirectResponse
    {
        $this->authorize('create', KpiReview::class);

        $period = $this->resolvePeriod($request->input('month'));

        $result = KpiReviewOpener::openMonth($period);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $result['opened'] === 0
                ? __('Every eligible employee already has a review for :month.', ['month' => $period->format('F Y')])
                : __(':count review(s) opened for :month.', [
                    'count' => $result['opened'],
                    'month' => $period->format('F Y'),
                ]),
        ]);

        return to_route('admin.kpi-reviews.index', ['month' => $period->format('Y-m')]);
    }

    /**
     * Save HR's ratings. Partial saves are allowed; release is where
     * completeness is enforced.
     */
    public function update(StoreKpiScoresRequest $request, KpiReview $review): RedirectResponse
    {
        DB::transaction(function () use ($request, $review): void {
            $rows = $review->scores()->get()->keyBy('id');

            foreach ($request->validated('scores') as $submitted) {
                $score = $rows->get($submitted['id']);

                // Rows are addressed by id, so confirm each belongs to this
                // review -- otherwise an id from somebody else's scorecard
                // could be written through this route.
                if ($score === null) {
                    continue;
                }

                $score->update([
                    'rating' => $submitted['rating'] ?? null,
                    'remarks' => $submitted['remarks'] ?? null,
                ]);
            }

            $review->update([
                'overall_remarks' => $request->validated('overall_remarks'),
                'scored_by' => $request->user()->id,
            ]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Scores saved.')]);

        return back();
    }

    /**
     * Show the employee the review.
     */
    public function release(Request $request, KpiReview $review): RedirectResponse
    {
        $this->authorize('release', $review);

        // Only a draft can be released. The button disappears once it has
        // been, but a double-submit or a stale tab still reaches this route,
        // and releasing twice would restamp a score somebody has already read
        // and acknowledged.
        abort_unless($review->isDraft(), 403);

        $review->load('scores');

        // An average taken over a half-filled scorecard is a wrong number
        // rather than a partial one -- the missing KPI's weight is silently
        // redistributed across the rest.
        abort_unless($review->isFullyScored(), 422, 'Every KPI needs a rating before this can be released.');

        $review->update([
            'status' => KpiReviewStatus::Released,
            'overall_score' => KpiScoring::weightedScore($review->scores),
            'scored_by' => $request->user()->id,
        ]);

        $review->forceFill(['released_at' => now()])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Review released to the employee.')]);

        return back();
    }

    public function destroy(KpiReview $review): RedirectResponse
    {
        $this->authorize('delete', $review);

        // Scores cascade with the review; their uploaded reports would not.
        $reports = $review->scores()->whereNotNull('external_report_path')->pluck('external_report_path')
            ->when($review->hasExternalReport(), fn ($paths) => $paths->push($review->external_report_path));

        $review->delete();

        Storage::disk('local')->delete($reports->all());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Review deleted.')]);

        return to_route('admin.kpi-reviews.index', ['month' => $review->period->format('Y-m')]);
    }

    /**
     * One employee's review history, for the staff record.
     *
     * @return list<array<string, mixed>>
     */
    public static function forEmployee(Employee $employee): array
    {
        return KpiReviewPayload::forEmployee($employee, true);
    }

    /**
     * The month being worked on.
     *
     * CarbonImmutable is not used here only because the rest of the file
     * copies before deriving; what matters is that a bad ?month= falls back to
     * the current month rather than throwing at somebody browsing.
     */
    private function resolvePeriod(mixed $month): Carbon
    {
        if (! is_string($month) || $month === '') {
            return Carbon::today()->startOfMonth();
        }

        try {
            return Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        } catch (\Throwable) {
            return Carbon::today()->startOfMonth();
        }
    }
}
