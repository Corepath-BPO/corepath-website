<script setup lang="ts">
import { StackedBar } from '@unovis/ts';
import {
    VisAxis,
    VisStackedBar,
    VisTooltip,
    VisXYContainer,
} from '@unovis/vue';
import { computed } from 'vue';
import { ChartContainer } from '@/components/ui/chart';
import type { ChartConfig } from '@/components/ui/chart';

/**
 * Discrete periods compared against each other.
 *
 * Bars rather than an area: quarters and months here are counted events, and
 * the reading is "which period was higher", not the shape of a continuous
 * trend. Every bar keeps its own tick label, since the categories are the
 * point rather than a dense time axis.
 */
type Row = {
    label: string;
    value: number;
    /** Where this bar's own records live, when there is a page for them. */
    href?: string | null;
};

/**
 * Pressing a bar opens the records behind it. Emitted rather than navigated
 * here so the chart stays a chart and the page decides what a click means.
 */
const emit = defineEmits<{ select: [row: Row] }>();

const props = withDefaults(
    defineProps<{
        rows: Row[];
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

const x = (_: unknown, i: number) => i;
const y = (d: { value: number }) => d.value;

const tickFormat = (value: number): string =>
    props.rows[Math.round(value)]?.label ?? '';

/**
 * What a stacked bar element carries as its d3 datum: Unovis wraps the row
 * rather than binding it directly. Its `events` config unwraps this before
 * calling a handler, but tooltip triggers read the bound datum raw, so the
 * wrapper arrives here as-is and the row has to be taken off it. Reading
 * `label` off the wrapper is what renders the tooltip as "undefined".
 */
type BarDatum = Row | { datum: Row };

const rowOf = (datum: BarDatum | undefined): Row | undefined =>
    datum && 'datum' in datum ? datum.datum : datum;

/**
 * Written directly rather than through ChartTooltipContent: a bar arrives as
 * its own datum, not the keyed XY payload that component reads. Markup mirrors
 * the shadcn tooltip so both read the same.
 *
 * The label is read off the row itself. Looking the row up by value instead
 * would return the first row holding that value, which mislabels every
 * repeated count -- two quarters that both hired 3 people would both name the
 * earlier quarter.
 */
const barTooltip = (datum: BarDatum | undefined): string => {
    const row = rowOf(datum);

    if (!row) {
        return '';
    }

    return `
        <div class="border-border/50 bg-background grid min-w-32 items-start gap-1.5 rounded-lg border px-2.5 py-1.5 text-xs shadow-xl">
            <div class="flex items-center gap-1.5">
                <div class="h-2.5 w-2.5 shrink-0 rounded-[2px]" style="background:var(--chart-1)"></div>
                <span class="text-muted-foreground">${row.label}</span>
                <span class="text-foreground ml-auto font-mono font-medium tabular-nums">
                    ${row.value}
                </span>
            </div>
        </div>`;
};

const triggers = computed(() => ({
    [StackedBar.selectors.bar]: barTooltip,
}));

/**
 * Unovis unwraps its own datum before calling an events handler, so the row
 * arrives here directly -- unlike a tooltip trigger, which gets the wrapper.
 */
const events = computed(() => ({
    [StackedBar.selectors.bar]: {
        click: (row: Row) => {
            if (row?.href) {
                emit('select', row);
            }
        },
    },
}));

/** Only offer the affordance where at least one bar leads somewhere. */
const clickable = computed(() => props.rows.some((row) => row.href));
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
        class="w-full"
        :style="{ height: `${height + 24}px` }"
    >
        <VisXYContainer
            :data="rows"
            :height="height"
            :margin="{ top: 8, bottom: 4 }"
        >
            <VisStackedBar
                :x="x"
                :y="y"
                color="var(--chart-1)"
                :rounded-corners="4"
                :bar-padding="0.25"
                :events="events"
                :class="clickable ? '[&_rect]:cursor-pointer' : ''"
            />
            <VisTooltip :triggers="triggers" />
            <VisAxis type="x" :tick-format="tickFormat" :grid-line="false" />
            <VisAxis type="y" :tick-line="false" :num-ticks="4" />
        </VisXYContainer>
    </ChartContainer>
</template>
