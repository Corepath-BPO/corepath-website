<script setup lang="ts">
import type { Component } from 'vue';

/**
 * A single headline figure.
 *
 * Not every number wants a chart: one value with no comparison is read faster
 * as text than as a one-bar plot.
 *
 * Styled to match the coloured stat cards on the rest of the HR dashboard --
 * same gradient, border, and icon tile -- so the analytics tab does not read
 * as a different application.
 */
withDefaults(
    defineProps<{
        label: string;
        value: string | number;
        /** Smaller qualifier under the figure, e.g. what the number excludes. */
        hint?: string;
        icon?: Component;
        /** Tailwind colour name matching the dashboard's existing tiles. */
        tone?: 'sky' | 'emerald' | 'violet' | 'amber';
    }>(),
    { tone: 'sky' },
);

/**
 * Written out rather than interpolated: Tailwind scans source for whole class
 * names, so a constructed `from-${tone}-500/15` is never emitted.
 */
const TONES = {
    sky: {
        shell: 'border-sky-500/20 bg-gradient-to-br from-sky-500/15 to-sky-500/5',
        icon: 'bg-sky-500/20 text-sky-600 dark:text-sky-400',
    },
    emerald: {
        shell: 'border-emerald-500/20 bg-gradient-to-br from-emerald-500/15 to-emerald-500/5',
        icon: 'bg-emerald-500/20 text-emerald-600 dark:text-emerald-400',
    },
    violet: {
        shell: 'border-violet-500/20 bg-gradient-to-br from-violet-500/15 to-violet-500/5',
        icon: 'bg-violet-500/20 text-violet-600 dark:text-violet-400',
    },
    amber: {
        shell: 'border-amber-500/20 bg-gradient-to-br from-amber-500/15 to-amber-500/5',
        icon: 'bg-amber-500/20 text-amber-600 dark:text-amber-400',
    },
} as const;
</script>

<template>
    <div class="rounded-xl border p-5" :class="TONES[tone].shell">
        <div
            v-if="icon"
            class="grid h-10 w-10 place-items-center rounded-lg"
            :class="TONES[tone].icon"
        >
            <component :is="icon" class="h-5 w-5" />
        </div>
        <p class="mt-4 text-3xl font-black tabular-nums">{{ value }}</p>
        <p class="text-xs font-medium text-muted-foreground">{{ label }}</p>
        <p v-if="hint" class="mt-0.5 text-xs text-muted-foreground/80">
            {{ hint }}
        </p>
    </div>
</template>
