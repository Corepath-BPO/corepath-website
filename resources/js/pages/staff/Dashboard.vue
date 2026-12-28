<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    CalendarClock,
    CalendarDays,
    Megaphone,
    Pin,
    Trophy,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import CelebrationBanner from '@/components/CelebrationBanner.vue';
import StaffAvatar from '@/components/StaffAvatar.vue';
import TimeClockCard from '@/components/TimeClockCard.vue';
import { Badge } from '@/components/ui/badge';
import { Card } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { formatDays } from '@/lib/leave-credits';
import { dashboard, wallOfFame } from '@/routes';
import * as announcementRoutes from '@/routes/announcements';
import * as leaves from '@/routes/leaves';
import type { RestBreakOption } from '@/types/attendance';

const props = defineProps<{
    today: {
        status: 'not_started' | 'working' | 'on_break' | 'completed';
        clock_in_at: string | null;
        meal_break: string | null;
        clock_out_at: string | null;
        worked_minutes: number | null;
        rest_breaks: RestBreakOption[];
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
    announcements: {
        id: number;
        title: string;
        body: string;
        is_pinned: boolean;
        is_read: boolean;
        author_name: string | null;
        created_at: string;
        posted_on: string | null;
    }[];
    /** Set only on the signed-in person's own birthday or work anniversary. */
    celebration: { birthday: boolean; anniversaryYears: number | null } | null;
    honoree: {
        name: string;
        role: string | null;
        title: string;
        period: string;
        citation: string | null;
        photo: string | null;
        is_public: boolean;
    } | null;
    upcomingHolidays: { date: string; name: string; country: string }[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
    },
});

const honoreeOpen = ref(false);

/** Initials for an honoree with no photo on file. */
const honoreeInitials = computed(() =>
    (props.honoree?.name ?? '')
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase() ?? '')
        .join(''),
);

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
        <!--
            The greeting replaces the usual welcome rather than stacking on
            top of it: two banners at the top of the page make the day look
            like an alert, and the ordinary one says nothing this one doesn't.
        -->
        <CelebrationBanner
            v-if="celebration"
            :celebration="celebration"
            :name="firstName"
        />

        <div
            v-else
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
                    <Card class="gap-0 p-5">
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
                        <!-- Scrolls rather than squeezing: four columns do not fit a phone. -->
                        <div v-else class="mt-4 overflow-x-auto">
                            <table class="w-full text-sm">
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
                                <tbody
                                    class="divide-y divide-sidebar-border/60"
                                >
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
                    </Card>

                    <Card class="gap-0 p-5">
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
                                        {{ formatDays(leave.days) }}
                                    </p>
                                </div>
                                <Badge
                                    variant="secondary"
                                    :class="statusBadgeTone(leave.status)"
                                >
                                    {{ leave.status_label }}
                                </Badge>
                            </li>
                        </ul>
                    </Card>
                </div>
            </div>

            <!-- LEAVE SUMMARY + QUICK LINKS -->
            <div class="grid gap-4">
                <Card class="gap-0 p-5">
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
                        Leaves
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
                </Card>

                <!-- CURRENT HONOREE -->
                <Card
                    v-if="honoree"
                    class="gap-0 border-primary/30 bg-primary/5 p-5"
                >
                    <!--
                        The card carries every field already; the dialog exists
                        for the citation, which is clamped here, and for a photo
                        big enough to recognise a colleague by.
                    -->
                    <button
                        type="button"
                        class="w-full cursor-pointer text-left"
                        :aria-label="`Read about ${honoree.name}, ${honoree.title}`"
                        @click="honoreeOpen = true"
                    >
                        <div class="flex items-center gap-2">
                            <Trophy class="h-5 w-5 text-primary" />
                            <p
                                class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                            >
                                {{ honoree.title }}
                            </p>
                        </div>
                        <div class="mt-3 flex items-center gap-3">
                            <StaffAvatar
                                :name="honoree.name"
                                :photo="honoree.photo"
                                size="size-12"
                            />
                            <div class="min-w-0">
                                <p class="font-semibold">{{ honoree.name }}</p>
                                <p class="text-xs text-muted-foreground">
                                    {{ honoree.period
                                    }}<template v-if="honoree.role">
                                        · {{ honoree.role }}</template
                                    >
                                </p>
                            </div>
                        </div>
                        <p
                            v-if="honoree.citation"
                            class="mt-3 line-clamp-3 text-sm text-muted-foreground"
                        >
                            {{ honoree.citation }}
                        </p>
                    </button>

                    <a
                        v-if="honoree.is_public"
                        :href="wallOfFame.url()"
                        class="mt-3 w-fit text-xs font-semibold text-primary hover:underline"
                    >
                        See the Wall of Fame →
                    </a>
                </Card>

                <Dialog v-if="honoree" v-model:open="honoreeOpen">
                    <DialogContent class="sm:max-w-md">
                        <DialogHeader>
                            <DialogTitle class="flex items-center gap-2">
                                <Trophy class="h-5 w-5 text-primary" />
                                {{ honoree.title }}
                            </DialogTitle>
                            <DialogDescription>
                                {{ honoree.period }}
                            </DialogDescription>
                        </DialogHeader>

                        <div class="space-y-4 text-center">
                            <div
                                class="mx-auto aspect-[4/5] w-40 overflow-hidden rounded-2xl bg-primary/10"
                            >
                                <img
                                    v-if="honoree.photo"
                                    :src="honoree.photo"
                                    :alt="honoree.name"
                                    class="h-full w-full object-cover"
                                />
                                <div
                                    v-else
                                    class="flex h-full w-full items-center justify-center text-4xl font-bold text-primary/60"
                                >
                                    {{ honoreeInitials }}
                                </div>
                            </div>

                            <div>
                                <p class="text-xl font-bold">
                                    {{ honoree.name }}
                                </p>
                                <p
                                    v-if="honoree.role"
                                    class="text-sm text-muted-foreground"
                                >
                                    {{ honoree.role }}
                                </p>
                            </div>

                            <p
                                v-if="honoree.citation"
                                class="text-left text-sm whitespace-pre-line text-muted-foreground"
                            >
                                {{ honoree.citation }}
                            </p>

                            <p
                                v-if="!honoree.is_public"
                                class="text-xs text-muted-foreground"
                            >
                                Recognised inside the company — not shown on the
                                public website.
                            </p>
                        </div>
                    </DialogContent>
                </Dialog>

                <!-- ANNOUNCEMENTS (compact) -->
                <Card v-if="announcements.length > 0" class="gap-0 p-5">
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
                            <!--
                                Opens the announcement. The body is clamped to
                                two lines here, so anything longer had nowhere
                                to be read in full.
                            -->
                            <Link
                                :href="
                                    announcementRoutes.index({
                                        query: { open: announcement.id },
                                    })
                                "
                                class="group block"
                            >
                                <div class="flex items-start gap-1.5">
                                    <span
                                        v-if="!announcement.is_read"
                                        class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-primary"
                                        aria-label="Unread"
                                    />
                                    <Pin
                                        v-if="announcement.is_pinned"
                                        class="mt-0.5 h-3.5 w-3.5 shrink-0 text-primary"
                                    />
                                    <p
                                        class="text-sm font-semibold group-hover:underline"
                                    >
                                        {{ announcement.title }}
                                    </p>
                                </div>
                                <p
                                    class="mt-0.5 line-clamp-2 text-xs text-muted-foreground"
                                >
                                    {{ announcement.body }}
                                </p>
                                <p
                                    class="mt-1 text-[11px] text-muted-foreground"
                                >
                                    {{ announcement.posted_on }}
                                </p>
                            </Link>
                        </li>
                    </ul>
                    <Link
                        :href="announcementRoutes.index()"
                        class="mt-3 w-fit text-xs font-semibold text-primary hover:underline"
                    >
                        See all announcements →
                    </Link>
                </Card>

                <!-- UPCOMING HOLIDAYS -->
                <Card v-if="upcomingHolidays.length > 0" class="gap-0 p-5">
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
                            <Badge
                                variant="secondary"
                                class="bg-rose-500/10 text-rose-600"
                            >
                                {{ holiday.country }}
                            </Badge>
                        </li>
                    </ul>
                </Card>
            </div>
        </div>
    </div>
</template>
