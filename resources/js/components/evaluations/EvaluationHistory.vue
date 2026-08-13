<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Badge } from '@/components/ui/badge';

/**
 * One employee's half-by-half appraisal results.
 *
 * Read-only on both surfaces that use it — HR's staff record and the
 * employee's own 201 File. Appraising happens on the appraisal page, so this
 * never edits anything.
 */
export type EvaluationRow = {
    id: number;
    period_label: string;
    status: string;
    status_label: string;
    tone: string;
    is_self_assessed: boolean;
    is_acknowledged: boolean;
    acknowledged_at: string | null;
    released_at: string | null;
    competencies: { id: number; competency_name: string }[];
    overall_score?: number | null;
    overall_band?: string | null;
    recommendation_short?: string | null;
    recommendation_tone?: string | null;
};

withDefaults(
    defineProps<{
        evaluations: EvaluationRow[];
        /** Builds a link to the appraisal page. Omitted on the employee's view. */
        evaluationUrl?: ((id: number) => string) | null;
        emptyLabel?: string;
    }>(),
    {
        evaluationUrl: null,
        emptyLabel: 'No performance evaluations yet.',
    },
);

const statusTone = (tone: string) => {
    if (tone === 'done') {
        return 'bg-emerald-500/10 text-emerald-600';
    }

    if (tone === 'pending') {
        return 'bg-sky-500/10 text-sky-600';
    }

    return 'bg-amber-500/10 text-amber-600';
};

const recommendationTone = (tone: string | null | undefined) => {
    if (tone === 'good') {
        return 'bg-emerald-500/10 text-emerald-600';
    }

    if (tone === 'poor') {
        return 'bg-destructive/10 text-destructive';
    }

    return 'bg-amber-500/10 text-amber-600';
};
</script>

<template>
    <div>
        <p
            v-if="evaluations.length === 0"
            class="py-6 text-center text-sm text-muted-foreground"
        >
            {{ emptyLabel }}
        </p>

        <ul v-else class="divide-y divide-sidebar-border/60">
            <li
                v-for="evaluation in evaluations"
                :key="evaluation.id"
                class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0"
            >
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <component
                            :is="evaluationUrl ? Link : 'p'"
                            :href="
                                evaluationUrl
                                    ? evaluationUrl(evaluation.id)
                                    : undefined
                            "
                            :class="[
                                'font-medium',
                                evaluationUrl
                                    ? 'underline-offset-4 hover:underline'
                                    : '',
                            ]"
                        >
                            {{ evaluation.period_label }}
                        </component>
                        <Badge
                            variant="secondary"
                            :class="statusTone(evaluation.tone)"
                        >
                            {{ evaluation.status_label }}
                        </Badge>
                        <Badge
                            v-if="evaluation.recommendation_short"
                            variant="secondary"
                            :class="
                                recommendationTone(
                                    evaluation.recommendation_tone,
                                )
                            "
                        >
                            {{ evaluation.recommendation_short }}
                        </Badge>
                    </div>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        {{ evaluation.competencies.length }}
                        {{
                            evaluation.competencies.length === 1
                                ? 'competency'
                                : 'competencies'
                        }}
                        <template v-if="evaluation.is_self_assessed">
                            · self-assessed
                        </template>
                        <template v-if="evaluation.acknowledged_at">
                            · acknowledged {{ evaluation.acknowledged_at }}
                        </template>
                    </p>
                </div>

                <div class="text-right">
                    <p
                        v-if="
                            evaluation.overall_score !== null &&
                            evaluation.overall_score !== undefined
                        "
                        class="text-lg font-bold tabular-nums"
                    >
                        {{ evaluation.overall_score.toFixed(2) }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        {{ evaluation.overall_band ?? 'Not yet released' }}
                    </p>
                </div>
            </li>
        </ul>
    </div>
</template>
