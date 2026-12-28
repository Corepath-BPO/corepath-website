<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ChevronDown, FileDown, PencilLine } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import OvertimeMark from '@/components/attendance/OvertimeMark.vue';
import ScheduleVariance from '@/components/attendance/ScheduleVariance.vue';
import type { Schedule } from '@/components/attendance/ScheduleVariance.vue';
import AttendanceCorrectionDialog from '@/components/AttendanceCorrectionDialog.vue';
import AttendanceDayDetail from '@/components/AttendanceDayDetail.vue';
import PageHeader from '@/components/PageHeader.vue';
import TimeClockCard from '@/components/TimeClockCard.vue';
import { Badge } from '@/components/ui/badge';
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
import * as attendanceRequests from '@/routes/attendance-requests';
import * as myTimeRoutes from '@/routes/my-time';
import type {
    CorrectableShift,
    RestBreakOption,
    RestBreakValues,
} from '@/types/attendance';
import type { ShiftOvertime } from '@/types/overtime';

type Punch = { label: string; date: string; at: string };

/** One shift — a time-in/time-out pair. A date may hold more than one. */
type Day = RestBreakValues & {
    /**
     * Null on a day with no shift assigned, and on the extra shifts of a day
     * that already has one. Staff see their own figures the moment HR does.
     */
    schedule: Schedule | null;
    /** Set when the punches fall inside overtime this person filed. */
    overtime: ShiftOvertime | null;
    id: number;
    work_date: string;
    end_date: string | null;
    status: string;
    clock_in_at: string | null;
    clock_out_at: string | null;
    clock_in_time: string | null;
    meal_break_start_time: string | null;
    meal_break_end_time: string | null;
    clock_out_time: string | null;
    clock_in_date: string | null;
    meal_break_start_date: string | null;
    meal_break_end_date: string | null;
    clock_out_date: string | null;
    worked_minutes: number | null;
    shift_minutes: number | null;
    break_minutes: number;
    worked_seconds: number | null;
    shift_seconds: number | null;
    break_seconds: number;
    meal_breaks: number;
    rest_breaks: number;
    rest_break_seconds: number;
    over_rest_break_minutes: number | null;
    punch_integrity: number;
    geo_integrity: number | null;
    punches: Punch[];
};

/** A correction this person has asked an admin to make. */
type Correction = {
    id: number;
    time_entry_id: number | null;
    work_date: string;
    clock_in: string | null;
    meal_break_start: string | null;
    meal_break_end: string | null;
    clock_out: string | null;
    /** Each as one phrase: "Morning Break 10:00 AM – 10:15 AM". */
    rest_breaks: string[];
    reason: string;
    status: 'pending' | 'approved' | 'declined';
    status_label: string;
    reviewed_by: string | null;
    review_note: string | null;
    created_at: string | null;
};

const props = defineProps<{
    today: {
        status: 'not_started' | 'working' | 'on_break' | 'completed';
        clock_in_at: string | null;
        meal_break: string | null;
        clock_out_at: string | null;
        worked_minutes: number | null;
        rest_breaks: RestBreakOption[];
    };
    days: Day[];
    corrections: Correction[];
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

// --- Correction requests ---
const correctionOpen = ref(false);
const correctionShift = ref<CorrectableShift | null>(null);

const openCorrection = (day: Day | null) => {
    correctionShift.value =
        day === null
            ? null
            : {
                  id: day.id,
                  work_date: day.work_date,
                  clock_in_time: day.clock_in_time,
                  meal_break_start_time: day.meal_break_start_time,
                  meal_break_end_time: day.meal_break_end_time,
                  clock_out_time: day.clock_out_time,
                  clock_in_date: day.clock_in_date,
                  meal_break_start_date: day.meal_break_start_date,
                  meal_break_end_date: day.meal_break_end_date,
                  clock_out_date: day.clock_out_date,
                  morning_break_start_time: day.morning_break_start_time,
                  morning_break_start_date: day.morning_break_start_date,
                  morning_break_end_time: day.morning_break_end_time,
                  morning_break_end_date: day.morning_break_end_date,
                  afternoon_break_start_time: day.afternoon_break_start_time,
                  afternoon_break_start_date: day.afternoon_break_start_date,
                  afternoon_break_end_time: day.afternoon_break_end_time,
                  afternoon_break_end_date: day.afternoon_break_end_date,
              };
    correctionOpen.value = true;
};

/**
 * Shifts with a request already open, so the button says so rather than
 * offering a second ask the server would only reject.
 */
const awaitingReview = computed(
    () =>
        new Set(
            props.corrections
                .filter(
                    (correction) =>
                        correction.status === 'pending' &&
                        correction.time_entry_id !== null,
                )
                .map((correction) => correction.time_entry_id as number),
        ),
);

const withdraw = (correction: Correction) => {
    router.delete(attendanceRequests.destroy.url(correction.id), {
        preserveScroll: true,
    });
};

const correctionVariant = (status: Correction['status']) =>
    status === 'approved'
        ? 'default'
        : status === 'declined'
          ? 'destructive'
          : 'secondary';

/** The punches a request asks for, read as one line. */
const correctionTimes = (correction: Correction) =>
    [
        correction.clock_in,
        correction.meal_break_start,
        correction.meal_break_end,
        correction.clock_out,
    ]
        .map((time) => time ?? '—')
        .join('  ·  ');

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
                    @click="openCorrection(null)"
                >
                    <PencilLine class="h-4 w-4" />
                    Request Correction
                </button>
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
                        <ScheduleVariance
                            class="hidden sm:flex"
                            :schedule="day.schedule"
                            compact
                        />
                        <OvertimeMark :overtime="day.overtime" />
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
                    <!--
                        Repeated inside the detail with the shift named: the
                        badge above says how much, and this says what it was
                        measured against.
                    -->
                    <div
                        class="mb-4 flex flex-wrap items-center gap-2 rounded-lg border bg-muted/30 px-4 py-3 text-sm"
                    >
                        <span class="text-xs text-muted-foreground">
                            Against schedule
                        </span>
                        <ScheduleVariance :schedule="day.schedule" />
                    </div>

                    <AttendanceDayDetail :day="day" />

                    <!--
                        Nobody edits their own timesheet, so the only thing to
                        offer on a wrong punch is the ask. Sits under the
                        detail, where the wrong number was just read.
                    -->
                    <div class="mt-4 flex justify-end">
                        <Badge
                            v-if="awaitingReview.has(day.id)"
                            variant="secondary"
                        >
                            Correction requested
                        </Badge>
                        <Button
                            v-else
                            variant="outline"
                            size="sm"
                            @click="openCorrection(day)"
                        >
                            <PencilLine class="h-4 w-4" />
                            Request a correction
                        </Button>
                    </div>
                </div>
            </div>
        </div>

        <template v-if="corrections.length > 0">
            <h2 class="text-lg font-bold tracking-tight">
                Correction Requests
            </h2>

            <div class="grid gap-3">
                <div
                    v-for="correction in corrections"
                    :key="correction.id"
                    class="rounded-xl border border-sidebar-border/70 bg-card px-5 py-4 dark:border-sidebar-border"
                >
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <span class="font-semibold">
                            {{ formatDay(correction.work_date) }}
                        </span>
                        <Badge :variant="correctionVariant(correction.status)">
                            {{ correction.status_label }}
                        </Badge>
                    </div>

                    <p class="mt-1 text-sm text-muted-foreground tabular-nums">
                        {{ correctionTimes(correction) }}
                    </p>
                    <p
                        v-if="correction.rest_breaks.length > 0"
                        class="mt-1 text-xs text-muted-foreground tabular-nums"
                    >
                        {{ correction.rest_breaks.join('  ·  ') }}
                    </p>

                    <p class="mt-2 text-sm whitespace-pre-line">
                        {{ correction.reason }}
                    </p>

                    <!-- The admin's answer, set apart from the ask. -->
                    <div
                        v-if="correction.review_note"
                        class="mt-3 rounded-md border-l-2 border-primary/40 bg-muted/60 px-3 py-2 text-sm"
                    >
                        <p class="text-xs text-muted-foreground">
                            {{ correction.reviewed_by }}
                        </p>
                        <p class="mt-0.5 whitespace-pre-line">
                            {{ correction.review_note }}
                        </p>
                    </div>

                    <div
                        v-if="correction.status === 'pending'"
                        class="mt-3 flex justify-end"
                    >
                        <Button
                            variant="ghost"
                            size="sm"
                            @click="withdraw(correction)"
                        >
                            Withdraw
                        </Button>
                    </div>
                </div>
            </div>
        </template>

        <AttendanceCorrectionDialog
            v-model:open="correctionOpen"
            :shift="correctionShift"
            :default-date="todayIso"
        />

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
