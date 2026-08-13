<script setup lang="ts">
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';

export type KpiRow = {
    id: number;
    name: string;
    description: string | null;
    target: string | null;
    weight: number;
    weight_label: string;
};

const props = withDefaults(
    defineProps<{
        kpis: KpiRow[];
        emptyLabel?: string;
    }>(),
    { emptyLabel: 'No KPIs set for this position.' },
);

const totalWeight = computed(() =>
    props.kpis.reduce((sum, kpi) => sum + kpi.weight, 0),
);

/** Trailing zeros dropped, matching how the server labels a single weight. */
const formatWeight = (weight: number) =>
    `${Number(weight.toFixed(2)).toString().replace(/\.0+$/, '')}%`;
</script>

<template>
    <div>
        <p
            v-if="kpis.length === 0"
            class="py-4 text-center text-sm text-muted-foreground"
        >
            {{ emptyLabel }}
        </p>

        <template v-else>
            <ul class="divide-y divide-sidebar-border/60">
                <li
                    v-for="kpi in kpis"
                    :key="kpi.id"
                    class="flex flex-wrap items-start justify-between gap-3 py-3 first:pt-0"
                >
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-medium">{{ kpi.name }}</p>
                        <p
                            v-if="kpi.target"
                            class="mt-0.5 text-xs text-muted-foreground"
                        >
                            Target: {{ kpi.target }}
                        </p>
                        <p
                            v-if="kpi.description"
                            class="mt-1 text-sm text-muted-foreground"
                        >
                            {{ kpi.description }}
                        </p>
                    </div>
                    <Badge
                        variant="secondary"
                        class="shrink-0 tabular-nums"
                        :title="`Worth ${kpi.weight_label} of the scorecard`"
                    >
                        {{ kpi.weight_label }}
                    </Badge>
                </li>
            </ul>

            <!-- The total is the thing that goes wrong: KPIs are added one at
                 a time, so a scorecard that stops at 80% is easy to leave
                 behind and impossible to spot from the rows alone. -->
            <p
                class="mt-3 border-t pt-3 text-xs"
                :class="
                    totalWeight === 100
                        ? 'text-muted-foreground'
                        : 'text-amber-600 dark:text-amber-500'
                "
            >
                <template v-if="totalWeight === 100">
                    Weights total 100%.
                </template>
                <template v-else-if="totalWeight < 100">
                    Weights total {{ formatWeight(totalWeight) }} —
                    {{ formatWeight(100 - totalWeight) }} unallocated.
                </template>
                <template v-else>
                    Weights total {{ formatWeight(totalWeight) }} —
                    {{ formatWeight(totalWeight - 100) }} over.
                </template>
            </p>
        </template>
    </div>
</template>
