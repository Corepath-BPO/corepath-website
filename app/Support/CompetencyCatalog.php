<?php

namespace App\Support;

/**
 * The nine behavioural competencies on COS's semi-annual review form.
 *
 * Read by CompetencySeeder for a fresh install and by the migration that
 * replaced the original six on a live one, so both land on the same list.
 *
 * The indicators are the form's, word for word. The form names only the
 * levels somebody was actually rated at in its Development Assessment
 * (the 22 Dec 2026 revision named eight more); the rest were written
 * to fit the same progression (1 is below the standard, 5 shapes it for
 * others) and HR can reword any of them on the Competencies page.
 *
 * Equal weights, because the form averages the nine straight: the sample's
 * 64.44% is 29 points of a possible 45. 11.11 x 8 + 11.12 totals 100, and the
 * extra hundredth moves no result at two decimals.
 */
class CompetencyCatalog
{
    /**
     * The form's three headings, each over three competencies, in the form's
     * order. A competency HR adds later under another name falls under
     * OTHER, so nothing on the appraisal goes missing from an export.
     *
     * @var array<string, list<string>>
     */
    public const GROUPS = [
        'Professional Accountability' => ['Reliability First', 'Ownership & Accountability', 'Adaptability'],
        'Organizational Contribution' => ['Client-Orientation', 'Leadership', 'Continuous Improvement'],
        'Workplace Effectiveness' => ['Collaboration', 'Problem-Solving', 'Communication'],
    ];

    public const OTHER = 'Other Competencies';

    /**
     * The heading a competency sits under on the form.
     */
    public static function groupFor(string $name): string
    {
        foreach (self::GROUPS as $group => $names) {
            if (in_array($name, $names, true)) {
                return $group;
            }
        }

        return self::OTHER;
    }

    /**
     * @return list<array{name: string, weight: float, description: string, indicators: list<string>, levels: list<string>}>
     */
    public static function behavioral(): array
    {
        $competencies = [
            [
                'name' => 'Reliability First',
                'description' => 'Work arrives when it was promised, complete and correct, without needing to be chased.',
                'indicators' => [
                    'Consistently meets agreed deadlines.',
                    'Requires fewer reminders.',
                    'Completes work accurately and completely.',
                    'Communicates issues before they become missed commitments.',
                    'Demonstrates consistent performance throughout the development period.',
                ],
                'levels' => ['Inconsistent', 'Consistent', 'Dependable', 'Builds reliable processes', 'Creates accountability'],
            ],
            [
                'name' => 'Ownership & Accountability',
                'description' => 'Takes the work on as their own and sees it through, mistakes included.',
                'indicators' => [
                    'Takes initiative without waiting for repeated instructions.',
                    'Follows tasks through completion.',
                    'Provides solutions when escalating issues.',
                    'Accepts responsibility for mistakes.',
                    'Demonstrates increased independence.',
                ],
                'levels' => ['Needs direction', 'Owns outcomes', 'Resolves issues', 'Drives accountability', 'Builds a culture of ownership'],
            ],
            [
                'name' => 'Communication',
                'description' => 'Says what needs saying, clearly, in the right tone and in time.',
                'indicators' => [
                    'Messages are clear and complete.',
                    'Fewer clarification requests occur.',
                    'Appropriate tone is consistently maintained.',
                    'Important information is communicated on time.',
                    'Employee communicates concerns professionally.',
                ],
                'levels' => ['Unclear or late', 'Clear & professional', 'Handles complex communication', 'Coaches others', 'Sets the communication standard'],
            ],
            [
                'name' => 'Client-Orientation',
                'description' => 'Knows what the client needs and keeps them informed.',
                'indicators' => [
                    'Meets client service expectations.',
                    'Responds appropriately to client concerns.',
                    'Demonstrates awareness of client priorities.',
                    'Provides timely updates.',
                    'Reduces avoidable client complaints or service errors.',
                ],
                'levels' => ['Reactive to clients', 'Meets client needs', 'Anticipates needs', 'Improves client processes', 'Builds client confidence'],
            ],
            [
                'name' => 'Problem-Solving',
                'description' => 'Finds the cause, not just the symptom, and fixes it so it stays fixed.',
                'indicators' => [
                    'Identifies root causes rather than symptoms.',
                    'Proposes practical solutions.',
                    'Resolves routine problems independently.',
                    'Escalates complex issues appropriately.',
                    'Reduces recurrence of previously identified problems.',
                ],
                'levels' => ['Needs help with routine issues', 'Resolves routine issues', 'Solves complex issues', 'Develops solutions', 'Leads strategic problem-solving'],
            ],
            [
                'name' => 'Continuous Improvement',
                'description' => 'Leaves the process better than they found it.',
                'indicators' => [
                    'Identifies meaningful improvement opportunities.',
                    'Makes practical recommendations.',
                    'Implements at least one approved improvement.',
                    'Demonstrates measurable or observable improvement.',
                    'Shares lessons learned.',
                ],
                'levels' => ['Follows existing methods', 'Suggests improvements', 'Drives improvements', 'Develops best practices', 'Creates improvement culture'],
            ],
            [
                'name' => 'Collaboration',
                'description' => 'Works with others toward the team\'s goals, not only their own.',
                'indicators' => [
                    'Coordinates effectively with others.',
                    'Shares relevant information on time.',
                    'Handles disagreements professionally.',
                    'Supports team objectives.',
                    'Demonstrates respect for different perspectives.',
                ],
                'levels' => ['Works in isolation', 'Cooperates when asked', 'Facilitates teamwork', 'Builds knowledge-sharing', 'Builds high-performing teams'],
            ],
            [
                'name' => 'Adaptability',
                'description' => 'Keeps performing when the process, the priorities or the client change.',
                'indicators' => [
                    'Learns new processes within the expected timeframe.',
                    'Adjusts priorities appropriately.',
                    'Maintains performance during change.',
                    'Requires progressively less support.',
                    'Responds constructively to changing requirements.',
                ],
                'levels' => ['Struggles with change', 'Adjusts effectively', 'Thrives under change', 'Leads others through change', 'Champions change'],
            ],
            [
                'name' => 'Leadership',
                'description' => 'Sets the example and helps others reach the expected outcome.',
                'indicators' => [
                    'Takes initiative.',
                    'Models company standards and behaviors.',
                    'Can guide others toward expected outcomes.',
                    'Demonstrates sound judgment.',
                    'Provides constructive support and feedback.',
                    'Successfully leads an appropriate project or task.',
                ],
                'levels' => ['Leads own work', 'Takes the lead when asked', 'Leads projects/people', 'Develops others', 'Shapes direction'],
            ],
        ];

        $last = count($competencies) - 1;

        return array_map(
            fn (array $competency, int $index): array => [
                ...$competency,
                'weight' => $index === $last ? 11.12 : 11.11,
            ],
            $competencies,
            array_keys($competencies),
        );
    }
}
