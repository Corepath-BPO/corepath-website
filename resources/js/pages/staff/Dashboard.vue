<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    CalendarClock,
    CalendarDays,
    CalendarRange,
    Megaphone,
    Pin,
} from 'lucide-vue-next';
import { computed } from 'vue';
import TimeClockCard from '@/components/TimeClockCard.vue';
import { dashboard, leaveCalendar } from '@/routes';
import * as leaves from '@/routes/leaves';

defineProps<{
    today: {
        status: 'not_started' | 'working' | 'on_break' | 'completed';
        clock_in_at: string | null;
        meal_break_start_at: string | null;
        meal_break_end_at: string | null;
        clock_out_at: string | null;
        worked_minutes: number | null;
    };
    leaveSummary: { pending: number; approvedUpcoming: number };
    recentLeaves: {
        id: number;
        leave_type_label: string;
        start_date: string;
        end_date: string;
        days: number;
        status: string;
        status_label: string;
    }[];
    recentAttendance: {
        work_date: string;
        clock_in_at: string | null;
        clock_out_at: string | null;
        worked_minutes: number | null;
    }[];
    onLeaveToday: { employee_name: string; leave_type_label: string }[];
    announcements: {
        id: number;
        title: string;
        body: string;
        is_pinned: boolean;
        author_name: string | null;
        created_at: string;
    }[];
    upcomingHolidays: { date: string; name: string; country: string }[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
    },
});

const page = usePage();
const firstName = computed(
    () => page.props.auth?.user?.name?.split(' ')[0] ?? 'there',
);

const formatDate = (iso: string) => {
    const d = new Date(iso + 'T00:00:00');

    return d.toLocaleDateString('en-US', {
        month: 'short',
        day: 'numeric',
        weekday: 'short',
    });
};

const formatHours = (minutes: number | null) => {
    if (!minutes) {
        return '—';
    }

    const h = Math.floor(minutes / 60);
    const m = minutes % 60;

    return `${h}h ${m}m`;
};

const statusBadgeTone = (status: string) => {
    if (status === 'approved') {
        return 'bg-emerald-500/10 text-emerald-600';
    }

    if (status === 'rejected') {
        return 'bg-destructive/10 text-destructive';
    }

    return 'bg-amber-500/10 text-amber-600';
};
</script>

<template>
    <Head title="My Dashboard" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <div
            class="overflow-hidden rounded-xl bg-gradient-to-r from-primary to-emerald-600 p-6 text-white shadow-sm"
        >
            <h1 class="text-2xl font-bold tracking-tight">
                Welcome back, {{ firstName }}
            </h1>
            <p class="mt-1 text-sm text-white/80">
                Track your time and manage your leave from here.
            </p>
        </div>

        <div class="grid gap-4 lg:grid-cols-3">
            <!-- TIME CLOCK + RECENT (left column) -->
            <div class="grid gap-4 lg:col-span-2">
                <TimeClockCard :today="today" compact />

                <div class="grid gap-4">
                    <div
                        class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
                    >
                        <p
                            class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                        >
                            Recent Attendance
                        </p>
                        <div
                            v-if="recentAttendance.length === 0"
                            class="mt-4 py-6 text-center text-sm text-muted-foreground"
                        >
                            No attendance records yet.
                        </div>
                        <table v-else class="mt-4 w-full text-sm">
                            <thead>
                                <tr class="text-xs text-muted-foreground">
                                    <th class="pb-2 text-left font-medium">
                                        Date
                                    </th>
                                    <th class="pb-2 text-left font-medium">
                                        In
                                    </th>
                                    <th class="pb-2 text-left font-medium">
                                        Out
                                    </th>
                                    <th class="pb-2 text-right font-medium">
                                        Hours
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-sidebar-border/60">
                                <tr
                                    v-for="e in recentAttendance"
                                    :key="e.work_date"
                                >
                                    <td class="py-2">
                                        {{ formatDate(e.work_date) }}
                                    </td>
                                    <td class="py-2">
                                        {{ e.clock_in_at ?? '—' }}
                                    </td>
                                    <td class="py-2">
                                        {{ e.clock_out_at ?? '—' }}
                                    </td>
                                    <td
                                        class="py-2 text-right font-medium tabular-nums"
                                    >
                                        {{ formatHours(e.worked_minutes) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div
                        class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
                    >
                        <div class="flex items-center justify-between">
                            <p
                                class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                            >
                                Recent Leave Applications
                            </p>
                            <Link
                                :href="leaves.index().url"
                                class="text-xs font-medium text-primary hover:underline"
                            >
                                View all
                            </Link>
                        </div>
                        <div
                            v-if="recentLeaves.length === 0"
                            class="mt-4 py-6 text-center text-sm text-muted-foreground"
                        >
                            No leave applications yet.
                        </div>
                        <ul
                            v-else
                            class="mt-4 divide-y divide-sidebar-border/60"
                        >
                            <li
                                v-for="leave in recentLeaves"
                                :key="leave.id"
                                class="flex items-center justify-between gap-3 py-3"
                            >
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium">
                                        {{ leave.leave_type_label }}
                                    </p>
                                    <p class="text-xs text-muted-foreground">
                                        {{ formatDate(leave.start_date) }} ·
                                        {{ leave.days }}
                                        {{ leave.days === 1 ? 'day' : 'days' }}
                                    </p>
                                </div>
                                <span
                                    :class="[
                                        'shrink-0 rounded-full px-2.5 py-1 text-xs font-medium',
                                        statusBadgeTone(leave.status),
                                    ]"
                                >
                                    {{ leave.status_label }}
                                </span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- LEAVE SUMMARY + QUICK LINKS -->
            <div class="grid gap-4">
                <div
                    class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
                >
                    <div class="flex items-center justify-between">
                        <CalendarDays class="h-5 w-5 text-primary" />
                        <Link
                            :href="leaves.index().url"
                            class="text-xs font-medium text-primary hover:underline"
                        >
                            Apply / View
                        </Link>
                    </div>
                    <p
                        class="mt-4 text-xs font-bold tracking-wider text-muted-foreground uppercase"
                    >
                        My Leaves
                    </p>
                    <div class="mt-2 flex items-end gap-6">
                        <div>
                            <p class="text-3xl font-black text-amber-600">
                                {{ leaveSummary.pending }}
                            </p>
                            <p class="text-xs text-muted-foreground">pending</p>
                        </div>
                        <div>
                            <p class="text-3xl font-black text-emerald-600">
                                {{ leaveSummary.approvedUpcoming }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                upcoming
                            </p>
                        </div>
                    </div>
                </div>

                <div
                    class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
                >
                    <div class="flex items-center gap-2">
                        <CalendarRange class="h-5 w-5 text-primary" />
                        <p
                            class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                        >
                            Out Today
                        </p>
                    </div>
                    <div
                        v-if="onLeaveToday.length === 0"
                        class="mt-3 text-sm text-muted-foreground"
                    >
                        Everyone is in today.
                    </div>
                    <ul v-else class="mt-3 space-y-2">
                        <li
                            v-for="(person, i) in onLeaveToday"
                            :key="i"
                            class="flex items-center justify-between gap-2 text-sm"
                        >
                            <span class="truncate">{{
                                person.employee_name
                            }}</span>
                            <span class="text-xs text-muted-foreground">{{
                                person.leave_type_label
                            }}</span>
                        </li>
                    </ul>
                    <Link
                        :href="leaveCalendar().url"
                        class="mt-3 inline-block text-xs font-medium text-primary hover:underline"
                    >
                        Open calendar
                    </Link>
                </div>

                <!-- ANNOUNCEMENTS (compact) -->
                <div
                    v-if="announcements.length > 0"
                    class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
                >
                    <div class="flex items-center gap-2">
                        <Megaphone class="h-5 w-5 text-primary" />
                        <p
                            class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                        >
                            Announcements
                        </p>
                    </div>
                    <ul class="mt-3 divide-y divide-sidebar-border/60">
                        <li
                            v-for="announcement in announcements"
                            :key="announcement.id"
                            class="py-2.5 first:pt-0 last:pb-0"
                        >
                            <div class="flex items-start gap-1.5">
                                <Pin
                                    v-if="announcement.is_pinned"
                                    class="mt-0.5 h-3.5 w-3.5 shrink-0 text-primary"
                                />
                                <p class="text-sm font-semibold">
                                    {{ announcement.title }}
                                </p>
                            </div>
                            <p
                                class="mt-0.5 line-clamp-2 text-xs text-muted-foreground"
                            >
                                {{ announcement.body }}
                            </p>
                            <p class="mt-1 text-[11px] text-muted-foreground">
                                {{ announcement.created_at }}
                            </p>
                        </li>
                    </ul>
                </div>

                <!-- UPCOMING HOLIDAYS -->
                <div
                    v-if="upcomingHolidays.length > 0"
                    class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
                >
                    <div class="flex items-center gap-2">
                        <CalendarClock class="h-5 w-5 text-primary" />
                        <p
                            class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                        >
                            Upcoming Holidays
                        </p>
                    </div>
                    <ul class="mt-3 divide-y divide-sidebar-border/60">
                        <li
                            v-for="(holiday, i) in upcomingHolidays"
                            :key="i"
                            class="flex items-center justify-between gap-3 py-2 first:pt-0 last:pb-0"
                        >
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium">
                                    {{ holiday.name }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    {{ formatDate(holiday.date) }}
                                </p>
                            </div>
                            <span
                                class="shrink-0 rounded-full bg-rose-500/10 px-2 py-0.5 text-[10px] font-semibold text-rose-600"
                            >
                                {{ holiday.country }}
                            </span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</template>
