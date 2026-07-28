<script setup lang="ts">
import { computed } from 'vue';

/**
 * A horizontal bar list — the default form for comparing magnitudes across
 * named categories, and readable at any label length because the labels run
 * along the reading direction rather than rotated under an axis.
 *
 * One series, so no legend: the card title names what is being counted. Bars
 * carry the accent; every number and label stays in text ink, so identity is
 * never colour-alone.
 */
const props = withDefaults(
    defineProps<{
        rows: { label: string; value: number; highlighted?: boolean }[];
        /** Appended to the tooltip, e.g. "days". */
        unit?: string;
        /** Shown instead of bars when everything is zero. */
        emptyLabel?: string;
    }>(),
    { unit: '', emptyLabel: 'Nothing recorded yet' },
);

const max = computed(() => Math.max(1, ...props.rows.map((row) => row.value)));

const total = computed(() =>
    props.rows.reduce((sum, row) => sum + row.value, 0),
);

/** Bars are scaled against the largest value, not the total. */
const width = (value: number): string => `${(value / max.value) * 100}%`;

const share = (value: number): string =>
    total.value === 0 ? '0%' : `${Math.round((value / total.value) * 100)}%`;
</script>

<template>
    <p
        v-if="total === 0"
        class="py-6 text-center text-sm text-muted-foreground"
    >
        {{ emptyLabel }}
    </p>

    <div v-else class="flex flex-col gap-2.5">
        <div
            v-for="row in rows"
            :key="row.label"
            class="group"
            :title="`${row.label}: ${row.value}${unit ? ' ' + unit : ''} (${share(row.value)})`"
        >
            <div class="mb-1 flex items-baseline justify-between gap-3">
                <span
                    class="truncate text-xs"
                    :class="
                        row.highlighted
                            ? 'font-semibold text-foreground'
                            : 'text-muted-foreground'
                    "
                >
                    {{ row.label }}
                </span>
                <span class="shrink-0 text-xs font-semibold tabular-nums">
                    {{ row.value }}
                    <span class="font-normal text-muted-foreground">
                        · {{ share(row.value) }}
                    </span>
                </span>
            </div>
            <!-- Track and fill: 2px radius on the data end, anchored left. -->
            <div class="h-2 w-full overflow-hidden rounded-sm bg-muted">
                <div
                    class="h-full rounded-sm transition-[width] duration-500"
                    :class="row.highlighted ? 'bg-primary' : 'bg-primary/70'"
                    :style="{ width: width(row.value) }"
                />
            </div>
        </div>
    </div>
</template>
