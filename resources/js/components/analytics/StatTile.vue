<script setup lang="ts">
import { Card } from '@/components/ui/card';

/**
 * A single headline figure.
 *
 * Not every number wants a chart: one value with no comparison is read faster
 * as text than as a one-bar plot.
 */
defineProps<{
    label: string;
    value: string | number;
    /** Smaller qualifier under the figure, e.g. what the number excludes. */
    hint?: string;
}>();
</script>

<template>
    <Card class="gap-0 p-5">
        <p
            class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
        >
            {{ label }}
        </p>
        <p class="mt-2 text-3xl font-black tabular-nums">{{ value }}</p>
        <p v-if="hint" class="mt-1 text-xs text-muted-foreground">
            {{ hint }}
        </p>
    </Card>
</template>
