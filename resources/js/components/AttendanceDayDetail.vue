<script setup lang="ts">
type Punch = { label: string; date: string; at: string };

defineProps<{
    day: {
        work_date: string;
        worked_seconds: number | null;
        shift_seconds: number | null;
        break_seconds: number;
        meal_breaks: number;
        rest_breaks: number;
        rest_break_seconds: number;
        /** Null while a rest break is still running. */
        over_rest_break_minutes: number | null;
        punch_integrity: number;
        geo_integrity: number | null;
        punches: Punch[];
    };
}>();

const formatDay = (iso: string) => {
    const d = new Date(iso + 'T00:00:00');

    return d.toLocaleDateString('en-US', {
        weekday: 'short',
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    });
};

const dur = (seconds: number | null) => {
    if (seconds === null || seconds === undefined) {
        return '—';
    }

    const h = Math.floor(seconds / 3600);
    const m = Math.floor((seconds % 3600) / 60);
    const s = seconds % 60;

    return `${h}h ${m}m ${s}s`;
};
</script>

<template>
    <div>
        <!-- Stat row -->
        <div class="grid grid-cols-2 gap-y-4 sm:grid-cols-3 lg:grid-cols-6">
            <div>
                <p
                    class="text-[11px] tracking-wide text-muted-foreground uppercase"
                >
                    Duration Worked
                </p>
                <p class="mt-0.5 font-bold">{{ dur(day.worked_seconds) }}</p>
            </div>
            <div>
                <p
                    class="text-[11px] tracking-wide text-muted-foreground uppercase"
                >
                    {{ day.rest_breaks }} Rest Breaks (paid)
                </p>
                <p class="mt-0.5 font-bold">
                    {{ dur(day.rest_break_seconds) }}
                </p>
                <p
                    v-if="day.over_rest_break_minutes"
                    class="text-xs text-amber-700 dark:text-amber-400"
                >
                    {{ day.over_rest_break_minutes }}m over
                </p>
            </div>
            <div>
                <p
                    class="text-[11px] tracking-wide text-muted-foreground uppercase"
                >
                    {{ day.meal_breaks }} Meal Breaks
                </p>
                <p class="mt-0.5 font-bold">{{ dur(day.break_seconds) }}</p>
            </div>
            <div>
                <p
                    class="text-[11px] tracking-wide text-muted-foreground uppercase"
                >
                    Break Duration
                </p>
                <p class="mt-0.5 font-bold">{{ dur(day.break_seconds) }}</p>
            </div>
            <div>
                <p
                    class="text-[11px] tracking-wide text-muted-foreground uppercase"
                >
                    Punch Integrity
                </p>
                <p
                    class="mt-0.5 font-bold"
                    :class="
                        day.punch_integrity === 100
                            ? 'text-emerald-600'
                            : 'text-amber-600'
                    "
                >
                    {{ day.punch_integrity }}%
                </p>
            </div>
            <div>
                <p
                    class="text-[11px] tracking-wide text-muted-foreground uppercase"
                >
                    Geo Integrity
                </p>
                <p
                    class="mt-0.5 font-bold text-muted-foreground"
                    title="Location capture is not enabled"
                >
                    {{
                        day.geo_integrity === null
                            ? 'N/A'
                            : day.geo_integrity + '%'
                    }}
                </p>
            </div>
        </div>

        <!-- Punches -->
        <p
            class="mt-6 text-xs font-bold tracking-wider text-muted-foreground uppercase"
        >
            Punches
        </p>
        <div
            v-if="day.punches.length === 0"
            class="mt-2 text-sm text-muted-foreground"
        >
            No punches recorded.
        </div>
        <!-- Scrolls rather than squeezing on a phone. -->
        <div v-else class="mt-2 overflow-x-auto">
            <table class="w-full text-sm">
                <tbody class="divide-y divide-sidebar-border/60">
                    <tr v-for="(punch, i) in day.punches" :key="i">
                        <td class="py-2 text-muted-foreground">
                            {{ formatDay(punch.date) }}
                        </td>
                        <td class="py-2 font-medium tabular-nums">
                            {{ punch.at }}
                        </td>
                        <td class="py-2">{{ punch.label }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Footer totals -->
        <div
            class="mt-5 flex flex-wrap justify-end gap-x-10 gap-y-3 border-t border-sidebar-border/60 pt-4 text-right"
        >
            <div>
                <p
                    class="text-[11px] tracking-wide text-muted-foreground uppercase"
                >
                    Shift Duration
                </p>
                <p class="mt-0.5 text-lg font-black tabular-nums">
                    {{ dur(day.shift_seconds) }}
                </p>
            </div>
            <div>
                <p
                    class="text-[11px] tracking-wide text-muted-foreground uppercase"
                >
                    Break Duration
                </p>
                <p class="mt-0.5 text-lg font-black tabular-nums">
                    {{ dur(day.break_seconds) }}
                </p>
            </div>
            <div>
                <p
                    class="text-[11px] tracking-wide text-muted-foreground uppercase"
                >
                    Net Duration
                </p>
                <p class="mt-0.5 text-lg font-black text-primary tabular-nums">
                    {{ dur(day.worked_seconds) }}
                </p>
            </div>
        </div>
    </div>
</template>
