/**
 * The semi-annual appraisal's arithmetic, for the screens that preview it
 * live. Mirrors App\Support\EvaluationScoring, which stamps the real figures
 * at release.
 *
 *   overall = KPI% × 75% + average(self%, supervisor%) × 25%
 */
import type { RatingOption } from '@/components/kpis/KpiRatingSelect.vue';

export type Band = {
    min: number;
    label: string;
    tone: string;
    description: string;
};

export type KpiMonth = {
    period: string;
    label: string;
    score: number;
    percent: number;
    band: string | null;
};

type Weighted = { competency_weight: number };

/**
 * Two decimals, half up, as PHP's round() gives them. Plain Math.round reads
 * 68.885 * 100 as 6888.4999… and rounds down; trimming to twelve significant
 * digits first removes that float noise.
 */
const round2 = (value: number): number =>
    Math.round(Number((value * 100).toPrecision(12))) / 100;

/**
 * 1-5 ratings as a percentage of the most they could score, or null while
 * any is unrated. 29 of a possible 45 reads 64.44%.
 */
export function competencyPercent(
    rows: Weighted[],
    ratings: (number | null | undefined)[],
): number | null {
    if (rows.length === 0 || ratings.some((rating) => rating == null)) {
        return null;
    }

    const totalWeight = rows.reduce(
        (sum, row) => sum + row.competency_weight,
        0,
    );

    if (totalWeight <= 0) {
        return null;
    }

    const weighted = rows.reduce(
        (sum, row, index) =>
            sum + (ratings[index] ?? 0) * row.competency_weight,
        0,
    );

    return round2((weighted / totalWeight / 5) * 100);
}

/**
 * The competency score and the overall result. Since the form's 22 Dec 2026
 * revision the competency score is the supervisor's alone; the employee's
 * self-assessment is shown beside it but not counted. A half with no KPI
 * months is the competency score at 100%.
 */
export function appraisalResult(
    kpiPercent: number | null,
    supervisorPercent: number | null,
    weights: { kpi: number; competency: number },
): { competency: number | null; overall: number | null } {
    if (supervisorPercent === null) {
        return { competency: null, overall: null };
    }

    const competency = round2(supervisorPercent);

    if (kpiPercent === null) {
        return { competency, overall: competency };
    }

    const total = weights.kpi + weights.competency;

    if (total <= 0) {
        return { competency, overall: null };
    }

    return {
        competency,
        overall: round2(
            (kpiPercent * weights.kpi +
                supervisorPercent * weights.competency) /
                total,
        ),
    };
}

export function bandFor(bands: Band[], percent: number | null): Band | null {
    if (percent === null) {
        return null;
    }

    // Judged on the whole percent the form prints, as the server does:
    // 90.4 reads 90, Satisfactory; 90.5 reads 91, Very Satisfactory.
    const whole = Math.round(Number(percent.toPrecision(12)));

    return bands.find((band) => whole >= band.min) ?? null;
}

/**
 * The rating choices for one competency: its own level names where it has
 * them ("2 — Consistent"), the general 1-5 scale where it does not.
 */
export function levelOptions(
    levels: string[] | undefined,
    fallback: RatingOption[],
): RatingOption[] {
    if (!levels || levels.length !== 5) {
        return fallback;
    }

    return [5, 4, 3, 2, 1].map((value) => ({
        value,
        label: `${value} — ${levels[value - 1]}`,
    }));
}

/** "Consistent (2)", or the bare number where the competency names no levels. */
export function levelLabel(
    levels: string[] | undefined,
    rating: number | null | undefined,
): string {
    if (rating == null) {
        return '—';
    }

    const name = levels?.[rating - 1];

    return name ? `${name} (${rating})` : `${rating} of 5`;
}

export const percent = (value: number | null | undefined): string =>
    value == null ? '—' : `${value.toFixed(2)}%`;

/** A semantic tone as a text colour. */
export function toneText(tone: string | null | undefined): string {
    if (tone === 'good') {
        return 'text-emerald-600';
    }

    if (tone === 'poor') {
        return 'text-destructive';
    }

    return 'text-amber-600';
}

export type ProfessionalLevel = {
    level: number;
    name: string;
    markers: string[];
};

/**
 * The straight mean of a column of 1-5 development ratings, or null while
 * any is unrated. The form divides by nine, unweighted.
 */
export function developmentAverage(
    ratings: (number | null | undefined)[],
): number | null {
    if (ratings.length === 0 || ratings.some((rating) => rating == null)) {
        return null;
    }

    return round2(
        ratings.reduce<number>((sum, rating) => sum + (rating ?? 0), 0) /
            ratings.length,
    );
}

/** The level an average names: 3.89 rounds to 4, Subject Matter Expert. */
export function professionalLevelFor(
    levels: ProfessionalLevel[],
    average: number | null,
): ProfessionalLevel | null {
    if (average === null) {
        return null;
    }

    const level = Math.min(5, Math.max(1, Math.round(average)));

    return levels.find((candidate) => candidate.level === level) ?? null;
}

/** "4 — Subject Matter Expert", best first, for the performance rating. */
export function professionalOptions(
    levels: ProfessionalLevel[],
): RatingOption[] {
    return [...levels]
        .sort((a, b) => b.level - a.level)
        .map((level) => ({
            value: level.level,
            label: `${level.level} — ${level.name}`,
        }));
}
