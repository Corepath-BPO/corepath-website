<script setup lang="ts">
type Punch = { label: string; at: string };

defineProps<{
    day: {
        work_date: string;
        worked_minutes: number | null;
        shift_minutes: number | null;
        break_minutes: number;
        meal_breaks: number;
        rest_breaks: number;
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

const dur = (minutes: number | null) => {
    if (minutes === null || minutes === undefined) {
        return '—';
    }

    const h = Math.floor(minutes / 60);
    const m = minutes % 60;

    return `${h}h ${m}m`;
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
                <p class="mt-0.5 font-bold">{{ dur(day.worked_minutes) }}</p>
            </div>
            <div>
                <p
                    class="text-[11px] tracking-wide text-muted-foreground uppercase"
                >
                    {{ day.rest_breaks }} Rest Breaks
                </p>
                <p class="mt-0.5 font-bold">0h 0m</p>
            </div>
            <div>
                <p
                    class="text-[11px] tracking-wide text-muted-foreground uppercase"
                >
                    {{ day.meal_breaks }} Meal Breaks
                </p>
                <p class="mt-0.5 font-bold">{{ dur(day.break_minutes) }}</p>
            </div>
            <div>
                <p
                    class="text-[11px] tracking-wide text-muted-foreground uppercase"
                >
                    Break Duration
                </p>
                <p class="mt-0.5 font-bold">{{ dur(day.break_minutes) }}</p>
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
        <table v-else class="mt-2 w-full text-sm">
            <tbody class="divide-y divide-sidebar-border/60">
                <tr v-for="(punch, i) in day.punches" :key="i">
                    <td class="py-2 text-muted-foreground">
                        {{ formatDay(day.work_date) }}
                    </td>
                    <td class="py-2 font-medium tabular-nums">
                        {{ punch.at }}
                    </td>
                    <td class="py-2">{{ punch.label }}</td>
                </tr>
            </tbody>
        </table>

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
                    {{ dur(day.shift_minutes) }}
                </p>
            </div>
            <div>
                <p
                    class="text-[11px] tracking-wide text-muted-foreground uppercase"
                >
                    Break Duration
                </p>
                <p class="mt-0.5 text-lg font-black tabular-nums">
                    {{ dur(day.break_minutes) }}
                </p>
            </div>
            <div>
                <p
                    class="text-[11px] tracking-wide text-muted-foreground uppercase"
                >
                    Net Duration
                </p>
                <p class="mt-0.5 text-lg font-black text-primary tabular-nums">
                    {{ dur(day.worked_minutes) }}
                </p>
            </div>
        </div>
    </div>
</template>
