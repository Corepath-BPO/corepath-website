<script setup lang="ts">
import { computed } from 'vue';

/**
 * Median pay per group, with the gap against the highest-paid group.
 *
 * Bars rather than a donut: pay is not a share of a whole, and the reading is
 * the distance between groups. Every row names its group size, because a gap
 * measured across two people and three is noise, not a finding.
 */
const props = withDefaults(
    defineProps<{
        rows: { label: string; value: number; count: number }[];
        /** Below this, a gap is labelled as too small a sample to read. */
        minimumGroup?: number;
    }>(),
    { minimumGroup: 3 },
);

const top = computed(() => Math.max(1, ...props.rows.map((r) => r.value)));

const peso = (amount: number): string =>
    new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP',
        maximumFractionDigits: 0,
    }).format(amount);

/** Difference from the best-paid group, as a percentage. */
const gap = (value: number): number =>
    top.value === 0 ? 0 : Math.round(((value - top.value) / top.value) * 100);
</script>

<template>
    <p
        v-if="rows.length === 0"
        class="py-6 text-center text-sm text-muted-foreground"
    >
        No salary records yet
    </p>

    <div v-else class="flex flex-col gap-2.5">
        <div v-for="row in rows" :key="row.label">
            <div class="mb-1 flex items-baseline justify-between gap-3">
                <span class="truncate text-xs text-muted-foreground">
                    {{ row.label }}
                    <span class="text-muted-foreground/70">
                        · n={{ row.count }}
                    </span>
                </span>
                <span class="shrink-0 text-xs font-semibold tabular-nums">
                    {{ peso(row.value) }}
                    <span
                        v-if="gap(row.value) < 0"
                        class="font-normal"
                        :class="
                            row.count < minimumGroup
                                ? 'text-muted-foreground'
                                : 'text-amber-600 dark:text-amber-400'
                        "
                    >
                        {{ gap(row.value) }}%
                    </span>
                </span>
            </div>
            <div class="h-2 w-full overflow-hidden rounded-sm bg-muted">
                <div
                    class="h-full rounded-sm bg-primary/70 transition-[width] duration-500"
                    :style="{ width: `${(row.value / top) * 100}%` }"
                />
            </div>
            <!--
                Said plainly rather than left for the reader to infer from n:
                a percentage gap over a couple of people invites a conclusion
                the sample cannot support.
            -->
            <p
                v-if="row.count < minimumGroup && gap(row.value) < 0"
                class="mt-0.5 text-[11px] text-muted-foreground"
            >
                Too few people to read as a gap.
            </p>
        </div>
    </div>
</template>
