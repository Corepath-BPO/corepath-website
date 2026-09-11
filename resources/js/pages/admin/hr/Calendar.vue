<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    CalendarClock,
    ChevronLeft,
    ChevronRight,
    History,
} from 'lucide-vue-next';
import { computed } from 'vue';
import PageHeader from '@/components/PageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Card } from '@/components/ui/card';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { formatDays } from '@/lib/leave-credits';
import {
    calendar as hrCalendar,
    dashboard as hrDashboard,
} from '@/routes/admin/hr';

type LeaveEvent = {
    id: number;
    employee_name: string;
    leave_type_label: string;
    start_date: string;
    end_date: string;
    day_portion_label: string;
    days: number;
    status: string;
    status_label: string;
};

type Holiday = { date: string; name: string; country: string };

const props = defineProps<{
    month: string;
    monthLabel: string;
    prevMonth: string;
    nextMonth: string;
    events: LeaveEvent[];
    holidays: Holiday[];
    upcoming: LeaveEvent[];
    history: LeaveEvent[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Human Resources', href: hrDashboard() },
            { title: 'Calendar', href: hrCalendar() },
        ],
    },
});

const weekdays = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

const todayIso = new Date().toLocaleDateString('en-CA');

const cells = computed(() => {
    const start = new Date(props.month + 'T00:00:00');
    const year = start.getFullYear();
    const monthIndex = start.getMonth();
    const firstWeekday = start.getDay();
    const daysInMonth = new Date(year, monthIndex + 1, 0).getDate();

    const result: { date: string | null }[] = [];

    for (let i = 0; i < firstWeekday; i++) {
        result.push({ date: null });
    }

    for (let day = 1; day <= daysInMonth; day++) {
        const mm = String(monthIndex + 1).padStart(2, '0');
        const dd = String(day).padStart(2, '0');
        result.push({ date: `${year}-${mm}-${dd}` });
    }

    while (result.length % 7 !== 0) {
        result.push({ date: null });
    }

    return result;
});

const eventsForDay = (date: string) =>
    props.events.filter((e) => e.start_date <= date && date <= e.end_date);

const holidaysForDay = (date: string) =>
    props.holidays.filter((h) => h.date === date);

const dayNumber = (date: string) => Number(date.slice(8, 10));

const chipTone = (event: LeaveEvent) => {
    if (event.status === 'approved') {
        return 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-400';
    }

    if (event.status === 'rejected') {
        return 'bg-destructive/10 text-destructive';
    }

    return 'bg-amber-500/15 text-amber-700 dark:text-amber-400';
};

const formatDate = (iso: string) =>
    new Date(iso + 'T00:00:00').toLocaleDateString('en-US', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    });

const formatRange = (start: string, end: string) =>
    start === end
        ? formatDate(start)
        : `${formatDate(start)} – ${formatDate(end)}`;

const initials = (name: string) =>
    name
        .split(' ')
        .map((p) => p[0])
        .filter(Boolean)
        .slice(0, 2)
        .join('')
        .toUpperCase();
</script>

<template>
    <Head title="HR Calendar" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Calendar"
            description="Every staff member's leave — this month, what's coming, and what's already been taken."
        >
            <template #actions>
                <Link
                    :href="hrCalendar({ query: { month: prevMonth } }).url"
                    class="grid h-9 w-9 place-items-center rounded-md bg-white/15 text-white transition hover:bg-white/25"
                    preserve-scroll
                >
                    <ChevronLeft class="h-4 w-4" />
                </Link>
                <span class="min-w-40 text-center text-sm font-semibold">
                    {{ monthLabel }}
                </span>
                <Link
                    :href="hrCalendar({ query: { month: nextMonth } }).url"
                    class="grid h-9 w-9 place-items-center rounded-md bg-white/15 text-white transition hover:bg-white/25"
                    preserve-scroll
                >
                    <ChevronRight class="h-4 w-4" />
                </Link>
            </template>
        </PageHeader>

        <div
            class="overflow-hidden rounded-xl border border-sidebar-border/70 bg-card dark:border-sidebar-border"
        >
            <div
                class="grid grid-cols-7 border-b border-sidebar-border/60 bg-muted/30 text-center text-xs font-semibold text-muted-foreground"
            >
                <div v-for="day in weekdays" :key="day" class="py-2">
                    {{ day }}
                </div>
            </div>

            <div class="grid grid-cols-7">
                <div
                    v-for="(cell, index) in cells"
                    :key="index"
                    class="min-h-28 border-r border-b border-sidebar-border/40 p-1.5 last:border-r-0"
                    :class="cell.date === null ? 'bg-muted/20' : ''"
                >
                    <template v-if="cell.date">
                        <div class="flex items-center justify-between px-1">
                            <span
                                :class="[
                                    'grid h-6 w-6 place-items-center rounded-full text-xs font-medium',
                                    cell.date === todayIso
                                        ? 'bg-primary text-primary-foreground'
                                        : 'text-muted-foreground',
                                ]"
                            >
                                {{ dayNumber(cell.date) }}
                            </span>
                        </div>
                        <div class="mt-1 space-y-1">
                            <div
                                v-for="(holiday, hi) in holidaysForDay(
                                    cell.date,
                                )"
                                :key="'h' + hi"
                                class="truncate rounded bg-rose-500/15 px-1.5 py-0.5 text-[11px] font-medium text-rose-700 dark:text-rose-400"
                                :title="`${holiday.name} (${holiday.country})`"
                            >
                                🎌 {{ holiday.name }}
                            </div>
                            <div
                                v-for="event in eventsForDay(cell.date)"
                                :key="event.id"
                                :class="[
                                    'truncate rounded px-1.5 py-0.5 text-[11px] font-medium',
                                    chipTone(event),
                                ]"
                                :title="`${event.employee_name} — ${event.leave_type_label} (${event.status_label})`"
                            >
                                {{ event.employee_name }}
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <!--
            The grid answers "who is out this month"; these answer "what is
            coming" and "what has already happened", which a single month
            cannot show without paging back and forth.
        -->
        <Tabs default-value="upcoming" class="flex flex-col gap-4">
            <TabsList class="self-start">
                <TabsTrigger value="upcoming">Upcoming</TabsTrigger>
                <TabsTrigger value="history">History</TabsTrigger>
            </TabsList>

            <TabsContent value="upcoming">
                <Card class="gap-0 p-5">
                    <div class="flex items-center gap-2">
                        <div
                            class="grid h-8 w-8 place-items-center rounded-lg bg-primary/10 text-primary"
                        >
                            <CalendarClock class="h-4 w-4" />
                        </div>
                        <p
                            class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                        >
                            Approved &amp; Upcoming
                        </p>
                    </div>

                    <p
                        v-if="upcoming.length === 0"
                        class="mt-6 py-6 text-center text-sm text-muted-foreground"
                    >
                        No upcoming approved leave.
                    </p>
                    <ul v-else class="mt-3 divide-y divide-sidebar-border/60">
                        <li
                            v-for="leave in upcoming"
                            :key="leave.id"
                            class="flex items-center gap-3 py-3 first:pt-0"
                        >
                            <span
                                class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-primary/10 text-xs font-bold text-primary"
                            >
                                {{ initials(leave.employee_name) }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium">
                                    {{ leave.employee_name }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    {{ leave.leave_type_label }} ·
                                    {{
                                        formatRange(
                                            leave.start_date,
                                            leave.end_date,
                                        )
                                    }}
                                    · {{ formatDays(leave.days) }}
                                    <template v-if="leave.days === 0.5">
                                        ({{ leave.day_portion_label }})
                                    </template>
                                </p>
                            </div>
                            <Badge variant="secondary" :class="chipTone(leave)">
                                {{ leave.status_label }}
                            </Badge>
                        </li>
                    </ul>
                </Card>
            </TabsContent>

            <TabsContent value="history">
                <Card class="gap-0 p-5">
                    <div class="flex items-center gap-2">
                        <div
                            class="grid h-8 w-8 place-items-center rounded-lg bg-muted text-muted-foreground"
                        >
                            <History class="h-4 w-4" />
                        </div>
                        <p
                            class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                        >
                            Past Leave · Every Outcome
                        </p>
                    </div>

                    <p
                        v-if="history.length === 0"
                        class="mt-6 py-6 text-center text-sm text-muted-foreground"
                    >
                        No leave has been taken yet.
                    </p>
                    <ul v-else class="mt-3 divide-y divide-sidebar-border/60">
                        <li
                            v-for="leave in history"
                            :key="leave.id"
                            class="flex items-center gap-3 py-3 first:pt-0"
                        >
                            <span
                                class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-muted text-xs font-bold text-muted-foreground"
                            >
                                {{ initials(leave.employee_name) }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium">
                                    {{ leave.employee_name }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    {{ leave.leave_type_label }} ·
                                    {{
                                        formatRange(
                                            leave.start_date,
                                            leave.end_date,
                                        )
                                    }}
                                    · {{ formatDays(leave.days) }}
                                    <template v-if="leave.days === 0.5">
                                        ({{ leave.day_portion_label }})
                                    </template>
                                </p>
                            </div>
                            <Badge variant="secondary" :class="chipTone(leave)">
                                {{ leave.status_label }}
                            </Badge>
                        </li>
                    </ul>
                </Card>
            </TabsContent>
        </Tabs>
    </div>
</template>
