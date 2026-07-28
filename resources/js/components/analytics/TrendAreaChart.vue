<script setup lang="ts">
import {
    VisArea,
    VisAxis,
    VisCrosshair,
    VisLine,
    VisTooltip,
    VisXYContainer,
} from '@unovis/vue';
import { computed } from 'vue';
import {
    ChartContainer,
    ChartTooltipContent,
    componentToString,
} from '@/components/ui/chart';
import type { ChartConfig } from '@/components/ui/chart';

/**
 * A measure over time.
 *
 * Area rather than bars because the reading is the shape of the trend, not a
 * comparison of individual months. One series, so no legend — the card title
 * names it — and a line on top of the fill so the trend stays legible where
 * the fill is faint.
 */
const props = withDefaults(
    defineProps<{
        rows: { label: string; value: number }[];
        /** Series name, used by the tooltip. */
        seriesLabel?: string;
        emptyLabel?: string;
        /** Plot height in px. Inline, since Tailwind cannot build a class from a prop. */
        height?: number;
    }>(),
    { seriesLabel: 'Value', emptyLabel: 'Nothing recorded yet', height: 180 },
);

const total = computed(() =>
    props.rows.reduce((sum, row) => sum + row.value, 0),
);

const config = computed<ChartConfig>(() => ({
    value: { label: props.seriesLabel, color: 'var(--chart-1)' },
}));

/**
 * The crosshair hands back the datum and its x index; the label has to come
 * from the row, since x is a position rather than a date.
 */
const tooltip = computed(() =>
    componentToString(config.value, ChartTooltipContent, {
        labelFormatter: (i: number | Date) =>
            props.rows[Math.round(Number(i))]?.label ?? '',
    }),
);

const x = (_: unknown, i: number) => i;
const y = (d: { value: number }) => d.value;

/**
 * Thin out tick labels rather than rotating them: twelve months on a narrow
 * card overlap, and a rotated axis is harder to read than a sparser one.
 */
const tickFormat = (value: number): string => {
    const row = props.rows[Math.round(value)];

    if (!row) {
        return '';
    }

    const step = props.rows.length > 8 ? 2 : 1;

    return Math.round(value) % step === 0 ? row.label : '';
};
</script>

<template>
    <p
        v-if="total === 0"
        class="py-6 text-center text-sm text-muted-foreground"
    >
        {{ emptyLabel }}
    </p>

    <ChartContainer
        v-else
        :config="config"
        cursor
        class="w-full"
        :style="{ height: `${height + 24}px` }"
    >
        <VisXYContainer
            :data="rows"
            :height="height"
            :margin="{ top: 8, bottom: 4 }"
        >
            <VisArea
                :x="x"
                :y="y"
                color="var(--chart-1)"
                :opacity="0.18"
                curve-type="monotoneX"
            />
            <VisLine
                :x="x"
                :y="y"
                color="var(--chart-1)"
                :line-width="2"
                curve-type="monotoneX"
            />
            <!-- Crosshair before the axes so the line sits under the ticks. -->
            <VisCrosshair color="var(--chart-1)" :template="tooltip" />
            <VisTooltip />
            <VisAxis type="x" :tick-format="tickFormat" :grid-line="false" />
            <VisAxis type="y" :tick-line="false" :num-ticks="4" />
        </VisXYContainer>
    </ChartContainer>
</template>
