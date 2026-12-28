<script setup lang="ts">
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';

/**
 * What one punched shift cost against the schedule it was meant to keep.
 *
 * Separate figures, never one. Lateness, an over-long break and an early
 * punch-out are different conversations, and a single "lost time" total
 * answers none of them.
 */
export type Schedule = {
    shift_name: string;
    shift_window: string;
    scheduled_start: string;
    scheduled_end: string;
    break_minutes: number;
    late_minutes: number;
    /** Null while the employee is still on break — it is not over yet. */
    over_break_minutes: number | null;
    /** Past the two paid 15-minute breaks. Noted, never docked. */
    over_rest_break_minutes: number | null;
    /** Null until the punch-out: an open shift is not yet short. */
    undertime_minutes: number | null;
    lost_minutes: number;
};

const props = withDefaults(
    defineProps<{
        schedule: Schedule | null;
        /** Drops the shift name, for a table that already has a column for it. */
        compact?: boolean;
    }>(),
    { compact: false },
);

/** "5m", "1h 12m" — minutes stay minutes until there is an hour of them. */
const duration = (minutes: number): string => {
    if (minutes < 60) {
        return `${minutes}m`;
    }

    const rest = minutes % 60;

    return rest === 0
        ? `${Math.floor(minutes / 60)}h`
        : `${Math.floor(minutes / 60)}h ${rest}m`;
};

const marks = computed(() => {
    const schedule = props.schedule;

    if (schedule === null) {
        return [];
    }

    return [
        { key: 'late', label: 'late', value: schedule.late_minutes },
        {
            key: 'break',
            label: 'over break',
            value: schedule.over_break_minutes,
        },
        {
            key: 'rest',
            label: 'over rest break',
            value: schedule.over_rest_break_minutes,
        },
        {
            key: 'under',
            label: 'short',
            value: schedule.undertime_minutes,
        },
    ].filter((mark) => mark.value !== null && mark.value > 0);
});
</script>

<template>
    <!--
        Not zeros: a day with no shift assigned is not a day worked perfectly,
        and the two have to be tellable apart at a glance.
    -->
    <span
        v-if="schedule === null"
        class="text-xs text-muted-foreground"
        title="No shift was assigned for this day, so there is no start time to measure against."
    >
        Unscheduled
    </span>

    <div v-else class="flex flex-wrap items-center gap-1.5">
        <Badge
            v-if="marks.length === 0"
            variant="secondary"
            class="bg-emerald-500/10 text-emerald-600 dark:text-emerald-400"
        >
            On time
        </Badge>

        <Badge
            v-for="mark in marks"
            :key="mark.key"
            variant="secondary"
            class="bg-amber-500/10 text-amber-700 dark:text-amber-400"
        >
            {{ duration(mark.value as number) }} {{ mark.label }}
        </Badge>

        <span
            v-if="!compact"
            class="text-xs text-muted-foreground"
            :title="`Due ${schedule.scheduled_start} to ${schedule.scheduled_end}, ${schedule.break_minutes} min break`"
        >
            {{ schedule.shift_name }}
        </span>
    </div>
</template>
