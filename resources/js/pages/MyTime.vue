<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ChevronDown, FileDown } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import AttendanceDayDetail from '@/components/AttendanceDayDetail.vue';
import PageHeader from '@/components/PageHeader.vue';
import TimeClockCard from '@/components/TimeClockCard.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { dashboard, myTime } from '@/routes';
import * as myTimeRoutes from '@/routes/my-time';

type Punch = { label: string; date: string; at: string };

/** One shift — a time-in/time-out pair. A date may hold more than one. */
type Day = {
    id: number;
    work_date: string;
    end_date: string | null;
    status: string;
    clock_in_at: string | null;
    clock_out_at: string | null;
    worked_minutes: number | null;
    shift_minutes: number | null;
    break_minutes: number;
    worked_seconds: number | null;
    shift_seconds: number | null;
    break_seconds: number;
    meal_breaks: number;
    rest_breaks: number;
    punch_integrity: number;
    geo_integrity: number | null;
    punches: Punch[];
};

const props = defineProps<{
    today: {
        status: 'not_started' | 'working' | 'on_break' | 'completed';
        clock_in_at: string | null;
        meal_break_start_at: string | null;
        meal_break_end_at: string | null;
        clock_out_at: string | null;
        worked_minutes: number | null;
    };
    days: Day[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Attendance', href: myTime() },
        ],
    },
});

// Most recent shift expanded by default. Keyed by shift id, not date: an
// overtime call-in gives one date two shifts, and a date key would collide and
// expand both at once.
const expanded = ref<Set<number>>(
    new Set(props.days.length > 0 ? [props.days[0].id] : []),
);

const toggle = (date: number) => {
    const next = new Set(expanded.value);

    if (next.has(date)) {
        next.delete(date);
    } else {
        next.add(date);
    }

    expanded.value = next;
};

const formatDay = (iso: string) => {
    const d = new Date(iso + 'T00:00:00');

    return d.toLocaleDateString('en-US', {
        weekday: 'short',
        day: '2-digit',
        month: 'short',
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

// --- Report date-range modal ---
const pad = (n: number) => String(n).padStart(2, '0');
const now = new Date();
const monthStart = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-01`;
const todayIso = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;

const reportDialogOpen = ref(false);
const reportFrom = ref(monthStart);
const reportTo = ref(todayIso);

const reportUrl = computed(
    () =>
        myTimeRoutes.report({
            query: { from: reportFrom.value, to: reportTo.value },
        }).url,
);
</script>

<template>
    <Head title="Attendance" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Attendance"
            description="Punch in and out and review your attendance, shift by shift."
        >
            <template #actions>
                <button
                    type="button"
                    class="inline-flex h-9 w-fit items-center gap-1.5 rounded-md bg-white/15 px-3 text-sm font-medium text-white transition hover:bg-white/25"
                    @click="reportDialogOpen = true"
                >
                    <FileDown class="h-4 w-4" />
                    Download Report
                </button>
            </template>
        </PageHeader>

        <TimeClockCard :today="today" />

        <h2 class="text-lg font-bold tracking-tight">Attendance History</h2>

        <div
            v-if="days.length === 0"
            class="rounded-xl border border-dashed border-sidebar-border/70 bg-card py-14 text-center text-sm text-muted-foreground dark:border-sidebar-border"
        >
            No attendance records yet.
        </div>

        <div v-else class="grid gap-3">
            <div
                v-for="day in days"
                :key="day.id"
                class="overflow-hidden rounded-xl border border-sidebar-border/70 bg-card dark:border-sidebar-border"
            >
                <!-- Summary header (click to expand) -->
                <button
                    type="button"
                    class="flex w-full items-center justify-between gap-3 px-5 py-4 text-left transition hover:bg-muted/30"
                    @click="toggle(day.id)"
                >
                    <div class="flex items-center gap-3">
                        <ChevronDown
                            class="h-4 w-4 text-muted-foreground transition"
                            :class="expanded.has(day.id) ? 'rotate-180' : ''"
                        />
                        <span class="font-semibold">
                            {{ formatDay(day.work_date) }}
                            <!--
                                An overnight shift punches out on the next date.
                                Naming both keeps 10 PM – 6 AM readable as one
                                stretch of work rather than a same-day mistake.
                            -->
                            <template v-if="day.end_date">
                                → {{ formatDay(day.end_date) }}
                            </template>
                        </span>
                    </div>
                    <div class="flex items-center gap-4 text-sm">
                        <span class="hidden text-muted-foreground sm:inline">
                            {{ day.clock_in_at ?? '—' }} –
                            {{ day.clock_out_at ?? '—' }}
                        </span>
                        <span class="font-bold tabular-nums">
                            {{ dur(day.worked_minutes) }}
                        </span>
                    </div>
                </button>

                <!-- Detail -->
                <div
                    v-if="expanded.has(day.id)"
                    class="border-t border-sidebar-border/60 px-5 pt-4 pb-5"
                >
                    <AttendanceDayDetail :day="day" />
                </div>
            </div>
        </div>

        <!-- Report date-range modal -->
        <Dialog v-model:open="reportDialogOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Download Attendance Report</DialogTitle>
                    <DialogDescription>
                        Choose the date range for your report.
                    </DialogDescription>
                </DialogHeader>

                <!-- Stacked on a phone: two date inputs side by side leave
                     neither wide enough to read at 390px. -->
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="text-sm font-medium" for="report_from">
                            From
                        </label>
                        <input
                            id="report_from"
                            v-model="reportFrom"
                            type="date"
                            class="mt-2 flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                        />
                    </div>
                    <div>
                        <label class="text-sm font-medium" for="report_to">
                            To
                        </label>
                        <input
                            id="report_to"
                            v-model="reportTo"
                            type="date"
                            class="mt-2 flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                        />
                    </div>
                </div>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="reportDialogOpen = false"
                    >
                        Cancel
                    </Button>
                    <Button as-child @click="reportDialogOpen = false">
                        <a :href="reportUrl" target="_blank" rel="noopener">
                            <FileDown class="h-4 w-4" />
                            Download
                        </a>
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
