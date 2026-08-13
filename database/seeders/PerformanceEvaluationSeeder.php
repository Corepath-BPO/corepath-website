<?php

namespace Database\Seeders;

use App\Enums\EmploymentStatus;
use App\Enums\EvaluationRecommendation;
use App\Enums\EvaluationStatus;
use App\Models\Employee;
use App\Models\EvaluationCompetency;
use App\Models\PerformanceEvaluation;
use App\Models\User;
use App\Support\EvaluationOpener;
use App\Support\EvaluationScoring;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Two half-years of appraisals, deliberately left in different states.
 *
 * The screens read completely differently depending on where an appraisal has
 * got to -- a draft hides HR's ratings and the recommendation from the
 * employee, a released one reveals them, an acknowledged one closes the loop
 * -- so seeding one state would show a third of the module. The current half
 * is left unacknowledged and partly un-self-assessed so the prompts and the
 * sidebar badge are both visible the first time the pages are opened.
 *
 * Appraisals are opened through EvaluationOpener rather than built by hand, so
 * the seeded data goes through the same competency snapshot the application
 * uses and cannot drift from it.
 */
class PerformanceEvaluationSeeder extends Seeder
{
    public function run(): void
    {
        if (PerformanceEvaluation::exists()) {
            $this->command?->info('Appraisals: already seeded, leaving them alone.');

            return;
        }

        $appraiser = User::query()
            ->where('is_admin', true)
            ->whereJsonContains('module_access', 'hr')
            ->first()
            ?? User::query()->where('is_admin', true)->first();

        $employees = Employee::query()
            ->where('employment_status', EmploymentStatus::Active)
            ->get();

        if ($employees->isEmpty()) {
            $this->command?->warn('Appraisals: nobody to appraise, skipped.');

            return;
        }

        $thisHalf = Carbon::today()->startOfMonth();
        $thisHalf->setMonth($thisHalf->month <= 6 ? 1 : 7);

        $opened = 0;

        foreach ($employees as $index => $employee) {
            // The half before this one is finished; this one is in progress.
            foreach ([6, 0] as $monthsAgo) {
                $period = $thisHalf->copy()->subMonths($monthsAgo);

                $evaluation = EvaluationOpener::open($employee, $period);

                if ($evaluation === null) {
                    continue;
                }

                $this->settle($evaluation, $monthsAgo, $index, $appraiser);
                $opened++;
            }
        }

        $this->command?->info("Appraisals: {$opened} seeded across {$employees->count()} employees.");
    }

    /**
     * Move a freshly opened appraisal to wherever its half should have got to.
     */
    private function settle(PerformanceEvaluation $evaluation, int $monthsAgo, int $index, ?User $appraiser): void
    {
        // Ratings walk across the bands as the index advances, so the seeded
        // data covers Outstanding through Needs Improvement rather than
        // showing one colour everywhere.
        $base = [5, 4, 4, 3, 3, 2][$index % 6];

        $evaluation->evaluationCompetencies->each(
            function (EvaluationCompetency $row, int $position) use ($base): void {
                $row->update([
                    'rating' => $this->clamp($base + ($position % 2)),
                    'remarks' => $position === 0
                        ? 'Consistently the person who picks the work up when a queue backs up.'
                        : null,
                    // The employee rates themselves a shade higher than HR
                    // does, which is what the two columns exist to show.
                    'self_rating' => $this->clamp($base + 1),
                    'self_remarks' => $position === 0
                        ? 'I took on the overflow twice this half and kept my own queue clear.'
                        : null,
                ]);
            }
        );

        $evaluation->refresh()->load('evaluationCompetencies');

        $evaluation->update([
            'overall_remarks' => $this->remarksFor($base),
            'development_notes' => $this->developmentFor($base),
            'training_needs' => $base >= 4
                ? 'Ready for the supervisory track: coaching and difficult-conversations workshops.'
                : 'Refresher on the account playbook, and a session on time management.',
            'recommendation' => $this->recommendationFor($base),
            'evaluated_by' => $appraiser?->id,
        ]);

        // The current half stays a draft: that is what the queue, the
        // self-assessment prompt and the badge all need to have something to
        // show.
        if ($monthsAgo === 0) {
            // Roughly half have submitted their side, so the appraisal screen
            // shows both the self-assessment and the "not submitted" notice.
            if ($index % 2 === 0) {
                $evaluation->markSelfAssessed();
            } else {
                $evaluation->evaluationCompetencies()
                    ->update(['self_rating' => null, 'self_remarks' => null]);
            }

            return;
        }

        $evaluation->markSelfAssessed();

        $breakdown = EvaluationScoring::kpiBreakdownFor($evaluation->employee, $evaluation->period);
        $kpiAverage = EvaluationScoring::kpiAverage($breakdown);
        $competencyScore = EvaluationScoring::competencyScore($evaluation->evaluationCompetencies);
        $blend = EvaluationScoring::blend($kpiAverage, $competencyScore);

        $evaluation->update([
            'status' => EvaluationStatus::Released,
            'kpi_breakdown' => $breakdown,
            'kpi_average' => $kpiAverage,
            'kpi_weight' => $blend['kpi_weight'],
            'competency_score' => $competencyScore,
            'competency_weight' => $blend['competency_weight'],
            'overall_score' => $blend['score'],
        ]);

        $evaluation->forceFill([
            'released_at' => $evaluation->period->copy()->addMonths(6)->addDays(5),
        ])->save();

        // Most of the finished half is closed off, but not all of it: an
        // appraisal nobody has confirmed reading is a state HR has to be able
        // to see.
        if ($index % 3 !== 0) {
            $evaluation->acknowledge();
        }
    }

    private function clamp(int $rating): int
    {
        return max(1, min(5, $rating));
    }

    private function recommendationFor(int $base): EvaluationRecommendation
    {
        return match (true) {
            $base >= 5 => EvaluationRecommendation::Promote,
            $base >= 4 => EvaluationRecommendation::Regularize,
            $base >= 3 => EvaluationRecommendation::Retain,
            default => EvaluationRecommendation::PerformanceImprovementPlan,
        };
    }

    private function remarksFor(int $base): string
    {
        return match (true) {
            $base >= 5 => 'An exceptional half. Held every target, carried the team through two months short-staffed, and is already doing parts of the role above this one.',
            $base >= 4 => 'A strong half. Quality and adherence were consistently above target. Handle time slipped in the last month and is worth watching, but nothing here gives concern.',
            $base >= 3 => 'A solid half against the targets set. Nothing of concern, and two areas where more consistency would move the score up a band.',
            default => 'Below target in several areas across the half. We have agreed weekly check-ins and a written improvement plan; the next appraisal should show movement.',
        };
    }

    private function developmentFor(int $base): string
    {
        return match (true) {
            $base >= 4 => 'Ready to start coaching newer agents. Would benefit from sitting in on calibration sessions before taking any formally.',
            $base >= 3 => 'Work on handling escalations without passing them up. Shadow a team leader for a fortnight.',
            default => 'Attendance and adherence first. Everything else follows from being on the floor when the queue is busy.',
        };
    }
}
