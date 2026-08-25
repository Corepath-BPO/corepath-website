/**
 * The offshore readiness assessment: ten questions about the things that
 * decide whether a dedicated offshore hire works or stalls — the work itself,
 * the systems it runs in, and the management around it.
 *
 * Scored client-side. Nothing is submitted: the point is to tell a visitor
 * where they stand and, when they are ready, send them to the consultation.
 */
export const readinessQuestions = [
    'Do you have recurring tasks that consume significant employee or leadership time?',
    'Can the role’s responsibilities be performed using online systems and communication tools?',
    'Have you documented the role’s primary responsibilities?',
    'Can you define the expected daily, weekly, and monthly outputs?',
    'Do you know which systems and software the employee will use?',
    'Can someone on your team provide onboarding and role-specific training?',
    'Do you have a manager who can provide direction, feedback, and approvals?',
    'Can you establish measurable performance standards for the role?',
    'Do you have clear escalation and decision-making guidelines?',
    'Are you prepared to integrate an offshore employee into your existing team?',
];

export type ReadinessAnswer = 'yes' | 'partly' | 'no';

export const readinessAnswers: {
    value: ReadinessAnswer;
    label: string;
    points: number;
}[] = [
    { value: 'yes', label: 'Yes', points: 2 },
    { value: 'partly', label: 'Partly', points: 1 },
    { value: 'no', label: 'No', points: 0 },
];

export type ReadinessBand = {
    min: number;
    max: number;
    title: string;
    text: string;
    ctaLabel: string;
    /** Where the band's button goes: the consultation form, or a download. */
    action: 'consultation' | 'scorecard';
};

export const readinessBands: ReadinessBand[] = [
    {
        min: 16,
        max: 20,
        title: 'Ready to Build',
        text: 'Your business appears ready to integrate a dedicated offshore employee. The next step is to define the role, expected outcomes, and hiring timeline.',
        ctaLabel: 'Discuss My Staffing Plan',
        action: 'consultation',
    },
    {
        min: 10,
        max: 15,
        title: 'Nearly Ready',
        text: 'You have a strong foundation, but a few processes or expectations may need to be clarified before hiring.',
        ctaLabel: 'Get a Free Readiness Review',
        action: 'consultation',
    },
    {
        min: 0,
        max: 9,
        title: 'Preparation Recommended',
        text: 'Your business may benefit from documenting the role, workflow, systems, and management structure before beginning recruitment.',
        ctaLabel: 'Download the Role Scorecard',
        action: 'scorecard',
    },
];

/** The band a score falls in. Bands cover 0–20 with no gaps, so one always matches. */
export function bandFor(score: number): ReadinessBand {
    return (
        readinessBands.find((band) => score >= band.min && score <= band.max) ??
        readinessBands[readinessBands.length - 1]
    );
}
