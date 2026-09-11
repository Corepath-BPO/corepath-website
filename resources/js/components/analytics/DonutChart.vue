<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Donut } from '@unovis/ts';
import { VisDonut, VisSingleContainer, VisTooltip } from '@unovis/vue';
import { computed } from 'vue';
import { ChartContainer } from '@/components/ui/chart';
import type { ChartConfig } from '@/components/ui/chart';

/**
 * Parts of a whole.
 *
 * The palette has five slots and they are never cycled, so a set with more
 * categories than that keeps its four largest and folds the remainder into a
 * single "Other" slice. Reusing a hue would put two different categories in
 * the same colour with nothing to tell them apart; dropping the tail silently
 * would make the shares add up to less than the whole.
 */
type Row = {
    label: string;
    value: number;
    /** Where this slice's own records live, when there is a page for them. */
    href?: string | null;
};

const props = withDefaults(
    defineProps<{
        rows: Row[];
        emptyLabel?: string;
    }>(),
    { emptyLabel: 'Nothing recorded yet' },
);

const total = computed(() =>
    props.rows.reduce((sum, row) => sum + row.value, 0),
);

/** Fixed slot order, never cycled. */
const PALETTE_SIZE = 5;

/**
 * Non-zero slices, largest first, with any tail beyond the palette collected
 * into "Other" so every slice keeps a colour of its own and the shares still
 * sum to the whole.
 */
const slices = computed(() => {
    const ranked = props.rows
        .filter((row) => row.value > 0)
        .sort((a, b) => b.value - a.value);

    if (ranked.length <= PALETTE_SIZE) {
        return ranked;
    }

    const kept = ranked.slice(0, PALETTE_SIZE - 1);
    const rest = ranked.slice(PALETTE_SIZE - 1);

    return [
        ...kept,
        {
            label: `Other (${rest.length})`,
            value: rest.reduce((sum, row) => sum + row.value, 0),
            // Deliberately unlinked: it is several categories at once, and
            // there is no single slice to open.
            href: null,
        },
    ];
});

const slot = (i: number): string => `var(--chart-${i + 1})`;

const config = computed<ChartConfig>(() =>
    Object.fromEntries(
        slices.value.map((row, i) => [
            row.label,
            { label: row.label, color: slot(i) },
        ]),
    ),
);

const values = computed(() => slices.value.map((row) => row.value));

const colors = computed(() => slices.value.map((_, i) => slot(i)));

const share = (value: number): string =>
    total.value === 0 ? '0%' : `${Math.round((value / total.value) * 100)}%`;

const value = (d: number) => d;

/**
 * Segment tooltip.
 *
 * Written directly rather than through ChartTooltipContent: that component
 * reads a keyed payload from an XY series, whereas a donut segment arrives as
 * a bare number and its index. Markup mirrors the shadcn tooltip so both read
 * the same.
 */
const segmentTooltip = (datum: { index?: number; data?: number }): string => {
    const i = datum?.index ?? 0;
    const row = slices.value[i];

    if (!row) {
        return '';
    }

    return `
        <div class="border-border/50 bg-background grid min-w-32 items-start gap-1.5 rounded-lg border px-2.5 py-1.5 text-xs shadow-xl">
            <div class="flex items-center gap-1.5">
                <div class="h-2.5 w-2.5 shrink-0 rounded-[2px]" style="background:${slot(i)}"></div>
                <span class="text-muted-foreground">${row.label}</span>
                <span class="text-foreground ml-auto font-mono font-medium tabular-nums">
                    ${row.value} · ${share(row.value)}
                </span>
            </div>
        </div>`;
};

const triggers = computed(() => ({
    [Donut.selectors.segment]: segmentTooltip,
}));
</script>

<template>
    <p
        v-if="total === 0"
        class="py-6 text-center text-sm text-muted-foreground"
    >
        {{ emptyLabel }}
    </p>

    <!--
        Stacked, not side-by-side: these sit in third-width cards now, and a
        legend beside a 160px donut wraps to one word per line.
    -->
    <div v-else class="flex flex-col items-center gap-4">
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
                <VisTooltip :triggers="triggers" />
            </VisSingleContainer>
        </ChartContainer>

        <!--
            Legend is always present, and every slice is labelled with its own
            count and share, so identity never rests on colour alone.
        -->
        <ul class="flex w-full min-w-0 flex-col gap-1.5">
            <!--
                The legend is where a slice is clicked, not the arc: a two
                degree segment is not a target anyone can hit. The link is a
                real anchor filling the row, so it can be tabbed to and opened
                in a new tab like any other.
            -->
            <li v-for="(row, i) in slices" :key="row.label">
                <component
                    :is="row.href ? Link : 'span'"
                    :href="row.href ?? undefined"
                    :class="[
                        'flex items-center gap-2 rounded-sm text-xs',
                        row.href ? 'hover:bg-muted/60' : '',
                    ]"
                >
                    <span
                        class="size-2.5 shrink-0 rounded-sm"
                        :style="{
                            backgroundColor: slot(i),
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
                </component>
            </li>
        </ul>
    </div>
</template>
