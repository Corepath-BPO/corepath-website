<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Badge } from '@/components/ui/badge';

/**
 * One employee's month-by-month results.
 *
 * Read-only on both surfaces that use it — HR's staff record and the
 * employee's own 201 File. Scoring happens on the review page itself, so this
 * never edits anything.
 */
export type KpiReviewRow = {
    id: number;
    period_label: string;
    status: string;
    status_label: string;
    tone: string;
    is_self_assessed: boolean;
    is_acknowledged: boolean;
    acknowledged_at: string | null;
    released_at: string | null;
    scores: { id: number; kpi_name: string; kpi_weight: number }[];
    overall_score?: number | null;
    overall_band?: string | null;
};

withDefaults(
    defineProps<{
        reviews: KpiReviewRow[];
        /** Builds a link to the scoring page. Omitted on the employee's view. */
        reviewUrl?: ((id: number) => string) | null;
        emptyLabel?: string;
    }>(),
    {
        reviewUrl: null,
        emptyLabel: 'No KPI reviews yet.',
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
</script>

<template>
    <div>
        <p
            v-if="reviews.length === 0"
            class="py-6 text-center text-sm text-muted-foreground"
        >
            {{ emptyLabel }}
        </p>

        <ul v-else class="divide-y divide-sidebar-border/60">
            <li
                v-for="review in reviews"
                :key="review.id"
                class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0"
            >
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <component
                            :is="reviewUrl ? Link : 'p'"
                            :href="reviewUrl ? reviewUrl(review.id) : undefined"
                            :class="[
                                'font-medium',
                                reviewUrl
                                    ? 'underline-offset-4 hover:underline'
                                    : '',
                            ]"
                        >
                            {{ review.period_label }}
                        </component>
                        <Badge
                            variant="secondary"
                            :class="statusTone(review.tone)"
                        >
                            {{ review.status_label }}
                        </Badge>
                    </div>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        {{ review.scores.length }}
                        {{ review.scores.length === 1 ? 'KPI' : 'KPIs' }}
                        <template v-if="review.is_self_assessed">
                            · self-assessed
                        </template>
                        <template v-if="review.acknowledged_at">
                            · acknowledged {{ review.acknowledged_at }}
                        </template>
                    </p>
                </div>

                <div class="text-right">
                    <p
                        v-if="
                            review.overall_score !== null &&
                            review.overall_score !== undefined
                        "
                        class="text-lg font-bold tabular-nums"
                    >
                        {{ review.overall_score.toFixed(2) }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        {{ review.overall_band ?? 'Not yet released' }}
                    </p>
                </div>
            </li>
        </ul>
    </div>
</template>
