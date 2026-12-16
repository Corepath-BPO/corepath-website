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
 * The behavioural score and the overall result. A self-assessment that was
 * never submitted leaves the supervisor's to stand alone; a half with no KPI
 * months is the behavioural score at 100%.
 */
export function appraisalResult(
    kpiPercent: number | null,
    selfPercent: number | null,
    supervisorPercent: number | null,
    weights: { kpi: number; competency: number },
): { competency: number | null; overall: number | null } {
    if (supervisorPercent === null) {
        return { competency: null, overall: null };
    }

    const competency =
        selfPercent === null
            ? supervisorPercent
            : // In whole hundredths, as the server does: 68.885 as a float
              // sits just under itself and would round down.
              (Math.round(selfPercent * 100) +
                  Math.round(supervisorPercent * 100)) /
              200;

    if (kpiPercent === null) {
        return { competency: round2(competency), overall: round2(competency) };
    }

    const total = weights.kpi + weights.competency;

    if (total <= 0) {
        return { competency: round2(competency), overall: null };
    }

    return {
        competency: round2(competency),
        overall: round2(
            (kpiPercent * weights.kpi + competency * weights.competency) /
                total,
        ),
    };
}

export function bandFor(bands: Band[], percent: number | null): Band | null {
    if (percent === null) {
        return null;
    }

    return bands.find((band) => percent >= band.min) ?? null;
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
