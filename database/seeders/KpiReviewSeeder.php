<?php

namespace Database\Seeders;

use App\Enums\EmploymentStatus;
use App\Enums\KpiReviewStatus;
use App\Models\Employee;
use App\Models\KpiReview;
use App\Models\KpiScore;
use App\Models\User;
use App\Support\KpiReviewOpener;
use App\Support\KpiScoring;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Three months of reviews, deliberately left in different states.
 *
 * The screens read completely differently depending on where a review has got
 * to -- a draft hides HR's ratings from the employee, a released one reveals
 * them, an acknowledged one closes the loop -- so seeding one state would show
 * a third of the module. The most recent month is left unacknowledged and
 * partly un-self-assessed so the prompts and the sidebar badge are both
 * visible the first time the pages are opened.
 *
 * Reviews are opened through KpiReviewOpener rather than built by hand, so the
 * seeded data goes through the same snapshot the application uses and cannot
 * drift from it.
 */
class KpiReviewSeeder extends Seeder
{
    public function run(): void
    {
        if (KpiReview::exists()) {
            $this->command?->info('KPI reviews: already seeded, leaving them alone.');

            return;
        }

        $scorer = User::query()
            ->where('is_admin', true)
            ->whereJsonContains('module_access', 'hr')
            ->first()
            ?? User::query()->where('is_admin', true)->first();

        $employees = Employee::query()
            ->where('employment_status', EmploymentStatus::Active)
            ->whereHas('position.kpis')
            ->with('position.kpis')
            ->get();

        if ($employees->isEmpty()) {
            $this->command?->warn('KPI reviews: nobody has KPIs to be reviewed against, skipped.');

            return;
        }

        $opened = 0;

        foreach ($employees as $index => $employee) {
            // Two months settled, one in progress. Enough to show a trend on
            // the history tab without seeding a year of noise.
            foreach ([2, 1, 0] as $monthsAgo) {
                $review = KpiReviewOpener::open(
                    $employee,
                    Carbon::today()->startOfMonth()->subMonths($monthsAgo),
                );

                if ($review === null) {
                    continue;
                }

                $this->settle($review, $monthsAgo, $index, $scorer);
                $opened++;
            }
        }

        $this->command?->info("KPI reviews: {$opened} seeded across {$employees->count()} employees.");
    }

    /**
     * Move a freshly opened review to wherever its month should have got to.
     */
    private function settle(KpiReview $review, int $monthsAgo, int $index, ?User $scorer): void
    {
        // Ratings walk across the bands as the index advances, so the seeded
        // data covers Outstanding through Needs Improvement rather than
        // showing one colour everywhere.
        $base = [5, 4, 4, 3, 3, 2][$index % 6];

        $review->scores->each(function (KpiScore $score, int $position) use ($base, $monthsAgo): void {
            $score->update([
                'rating' => $this->clampRating($base + ($position % 2) - $monthsAgo % 2),
                'remarks' => $position === 0
                    ? 'Held the target through the month, including the two weeks short-staffed.'
                    : null,
                // The employee rates themselves a shade higher than HR does,
                // which is what the two columns exist to show.
                'self_rating' => $this->clampRating($base + 1),
                'self_remarks' => $position === 0
                    ? 'Felt this was a strong month despite the coverage gaps.'
                    : null,
            ]);
        });

        $review->refresh()->load('scores');

        $review->update([
            'overall_remarks' => $this->remarksFor($base),
            'scored_by' => $scorer?->id,
        ]);

        // The current month stays a draft: that is what the queue, the
        // self-assessment prompt and the badge all need to have something to
        // show.
        if ($monthsAgo === 0) {
            // Roughly half have submitted their side, so the scoring screen
            // shows both the self-assessment and the "not submitted" notice.
            if ($index % 2 === 0) {
                $review->markSelfAssessed();
            } else {
                $review->scores()->update(['self_rating' => null, 'self_remarks' => null]);
            }

            return;
        }

        $review->markSelfAssessed();

        $review->update([
            'status' => KpiReviewStatus::Released,
            'overall_score' => KpiScoring::weightedScore($review->scores),
        ]);

        $review->forceFill([
            'released_at' => $review->period->copy()->endOfMonth()->addDays(3),
        ])->save();

        // The oldest month is closed off; the one before this leaves the
        // acknowledgement outstanding so the employee has something waiting.
        if ($monthsAgo === 2) {
            $review->acknowledge();
        }
    }

    private function clampRating(int $rating): int
    {
        return max(1, min(5, $rating));
    }

    private function remarksFor(int $base): string
    {
        return match (true) {
            $base >= 5 => 'An exceptional month. Held every target and picked up the slack while the team was two people short. Ready for more responsibility.',
            $base >= 4 => 'A strong month overall. Quality and adherence were consistently above target; handle time slipped in the last week and is worth watching.',
            $base >= 3 => 'A solid month against the targets set. Nothing of concern, and two areas where a little more consistency would move the score up.',
            default => 'Below target in several areas this month. We have agreed weekly check-ins and a coaching plan; the next review should show movement.',
        };
    }
}
