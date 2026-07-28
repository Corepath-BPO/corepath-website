<script setup lang="ts">
import { VisDonut, VisSingleContainer } from '@unovis/vue';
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
            </VisSingleContainer>
        </ChartContainer>

        <!--
            Legend is always present, and every slice is labelled with its own
            count and share, so identity never rests on colour alone.
        -->
        <ul class="flex w-full min-w-0 flex-col gap-1.5">
            <li
                v-for="(row, i) in slices"
                :key="row.label"
                class="flex items-center gap-2 text-xs"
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
            </li>
        </ul>
    </div>
</template>
