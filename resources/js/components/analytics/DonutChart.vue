<script setup lang="ts">
import { VisDonut, VisSingleContainer } from '@unovis/vue';
import { computed } from 'vue';
import { ChartContainer  } from '@/components/ui/chart';
import type {ChartConfig} from '@/components/ui/chart';

/**
 * Parts of a whole, for a handful of categories.
 *
 * Only used where the total genuinely is the population and the slices are few
 * — gender, civil status. Anything with many categories, or where the job is
 * comparing magnitudes rather than reading shares, gets a bar list instead:
 * angles are harder to compare than lengths.
 */
const props = withDefaults(
    defineProps<{
        rows: { label: string; value: number }[];
        emptyLabel?: string;
    }>(),
    { emptyLabel: 'Nothing recorded yet' },
);

const total = computed(() =>
    props.rows.reduce((sum, row) => sum + row.value, 0),
);

/** Non-zero only: an empty slice is a legend entry with nothing to point at. */
const slices = computed(() => props.rows.filter((row) => row.value > 0));

/**
 * Fixed slot order, never cycled. Beyond five, the tail folds into one slice
 * rather than inventing a sixth hue.
 */
const PALETTE_SIZE = 5;

const config = computed<ChartConfig>(() =>
    Object.fromEntries(
        slices.value.map((row, i) => [
            row.label,
            {
                label: row.label,
                color: `var(--chart-${Math.min(i + 1, PALETTE_SIZE)})`,
            },
        ]),
    ),
);

const values = computed(() => slices.value.map((row) => row.value));

const colors = computed(() =>
    slices.value.map((_, i) => `var(--chart-${Math.min(i + 1, PALETTE_SIZE)})`),
);

const share = (value: number): string =>
    total.value === 0 ? '0%' : `${Math.round((value / total.value) * 100)}%`;

const value = (d: number) => d;
</script>

<template>
    <p
        v-if="total === 0"
        class="py-6 text-center text-sm text-muted-foreground"
    >
        {{ emptyLabel }}
    </p>

    <div v-else class="flex flex-col gap-4 sm:flex-row sm:items-center">
        <ChartContainer
            :config="config"
            class="aspect-square h-40 w-40 shrink-0"
        >
            <VisSingleContainer :data="values" :height="160">
                <!-- arcWidth keeps it a donut: the hole is where the total goes. -->
                <VisDonut
                    :value="value"
                    :color="(_: number, i: number) => colors[i]"
                    :arc-width="22"
                    :corner-radius="2"
                    :pad-angle="0.02"
                />
            </VisSingleContainer>
        </ChartContainer>

        <!--
            Legend is always present, and every slice is labelled with its own
            count and share, so identity never rests on colour alone.
        -->
        <ul class="flex min-w-0 flex-1 flex-col gap-1.5">
            <li
                v-for="(row, i) in slices"
                :key="row.label"
                class="flex items-center gap-2 text-xs"
            >
                <span
                    class="size-2.5 shrink-0 rounded-sm"
                    :style="{
                        backgroundColor: `var(--chart-${Math.min(i + 1, PALETTE_SIZE)})`,
                    }"
                />
                <span class="truncate text-muted-foreground">{{
                    row.label
                }}</span>
                <span class="ml-auto shrink-0 font-semibold tabular-nums">
                    {{ row.value }}
                    <span class="font-normal text-muted-foreground">
                        · {{ share(row.value) }}
                    </span>
                </span>
            </li>
        </ul>
    </div>
</template>
