<script setup lang="ts">
import { GroupedBar } from '@unovis/ts';
import {
    VisAxis,
    VisGroupedBar,
    VisTooltip,
    VisXYContainer,
} from '@unovis/vue';
import { computed } from 'vue';
import { ChartContainer } from '@/components/ui/chart';
import type { ChartConfig } from '@/components/ui/chart';

type Row = {
    label: string;
    a: number;
    b: number;
    /** Where this period's own records live, when there is a page for them. */
    href?: string | null;
};

/**
 * Pressing either bar opens the period behind it -- both series at once,
 * since the question a quarter answers is what happened in it.
 */
const emit = defineEmits<{ select: [row: Row] }>();

/**
 * Two counted series compared period by period.
 *
 * Grouped rather than stacked: the reading is one series against the other
 * within each period (hired against left), which a stack turns into a total
 * and hides.
 */
const props = withDefaults(
    defineProps<{
        rows: Row[];
        seriesALabel: string;
        seriesBLabel: string;
        emptyLabel?: string;
        /** Plot height in px. Inline, since Tailwind cannot build a class from a prop. */
        height?: number;
    }>(),
    { emptyLabel: 'Nothing recorded yet', height: 240 },
);

const total = computed(() =>
    props.rows.reduce((sum, row) => sum + row.a + row.b, 0),
);

const COLOR_A = 'var(--chart-1)';
const COLOR_B = 'var(--chart-4)';

const config = computed<ChartConfig>(() => ({
    a: { label: props.seriesALabel, color: COLOR_A },
    b: { label: props.seriesBLabel, color: COLOR_B },
}));

const x = (_: unknown, i: number) => i;
const y = [(d: Row) => d.a, (d: Row) => d.b];

const tickFormat = (value: number): string =>
    props.rows[Math.round(value)]?.label ?? '';

/**
 * Written directly rather than through ChartTooltipContent: a bar arrives as
 * its own datum, not the keyed XY payload that component reads. Both series
 * are shown at once so the period can be read as a pair.
 */
const barTooltip = (datum: Row | undefined): string => {
    if (!datum) {
        return '';
    }

    const line = (color: string, label: string, value: number): string => `
        <div class="flex items-center gap-1.5">
            <div class="h-2.5 w-2.5 shrink-0 rounded-[2px]" style="background:${color}"></div>
            <span class="text-muted-foreground">${label}</span>
            <span class="text-foreground ml-auto font-mono font-medium tabular-nums">${value}</span>
        </div>`;

    return `
        <div class="border-border/50 bg-background grid min-w-40 items-start gap-1.5 rounded-lg border px-2.5 py-1.5 text-xs shadow-xl">
            <div class="font-medium">${datum.label}</div>
            ${line(COLOR_A, props.seriesALabel, datum.a)}
            ${line(COLOR_B, props.seriesBLabel, datum.b)}
        </div>`;
};

const triggers = computed(() => ({
    [GroupedBar.selectors.bar]: barTooltip,
}));

const events = computed(() => ({
    [GroupedBar.selectors.bar]: {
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

    <div v-else class="flex flex-col gap-3">
        <ChartContainer
            :config="config"
            class="w-full"
            :style="{ height: `${height + 24}px` }"
        >
            <VisXYContainer
                :data="rows"
                :height="height"
                :margin="{ top: 8, bottom: 4 }"
            >
                <VisGroupedBar
                    :x="x"
                    :y="y"
                    :color="[COLOR_A, COLOR_B]"
                    :rounded-corners="3"
                    :group-padding="0.2"
                    :events="events"
                    :class="clickable ? '[&_rect]:cursor-pointer' : ''"
                />
                <VisTooltip :triggers="triggers" />
                <VisAxis
                    type="x"
                    :tick-format="tickFormat"
                    :grid-line="false"
                />
                <VisAxis type="y" :tick-line="false" :num-ticks="4" />
            </VisXYContainer>
        </ChartContainer>

        <!-- Two series, so identity must not rest on colour alone. -->
        <ul class="flex flex-wrap items-center gap-4 text-xs">
            <li class="flex items-center gap-1.5">
                <span
                    class="size-2.5 rounded-sm"
                    :style="{ backgroundColor: COLOR_A }"
                />
                <span class="text-muted-foreground">{{ seriesALabel }}</span>
            </li>
            <li class="flex items-center gap-1.5">
                <span
                    class="size-2.5 rounded-sm"
                    :style="{ backgroundColor: COLOR_B }"
                />
                <span class="text-muted-foreground">{{ seriesBLabel }}</span>
            </li>
        </ul>
    </div>
</template>
