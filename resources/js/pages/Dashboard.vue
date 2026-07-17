<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import {
    AlertCircle,
    ArrowRight,
    Banknote,
    BarChart3,
    Briefcase,
    CalendarClock,
    CalendarOff,
    CalendarPlus,
    ChevronRight,
    ClipboardCheck,
    FileSignature,
    FileText,
    Image,
    Mail,
    Megaphone,
    MessageSquareQuote,
    Pin,
    Sparkles,
    TrendingUp,
    UserCheck,
    UserPlus,
    Users,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useWorkspace } from '@/composables/useWorkspace';
import { dashboard, leaveCalendar, myAssets } from '@/routes';
import * as adminAnnouncements from '@/routes/admin/announcements';
import * as adminApplications from '@/routes/admin/applications';
import * as adminCareers from '@/routes/admin/careers';
import * as adminContactRequests from '@/routes/admin/contact-requests';
import * as adminLeaveMonetizations from '@/routes/admin/leave-monetizations';
import * as adminLeaveRequests from '@/routes/admin/leave-requests';
import * as adminPartnerLogos from '@/routes/admin/partner-logos';
import * as adminStaff from '@/routes/admin/staff';
import * as adminTestimonials from '@/routes/admin/testimonials';
import * as adminUsers from '@/routes/admin/users';

const props = defineProps<{
    recruitment: {
        openPostings: number;
        totalPostings: number;
        totalApplications: number;
        newApplications: number;
        shortlisted: number;
        recentApplications: {
            id: number;
            full_name: string;
            posting_title: string | null;
            status: string;
            status_label: string;
            fit_score: number | null;
            created_at: string | null;
        }[];
    };
    hr: {
        totalStaff: number;
        activeStaff: number;
        presentToday: number;
        onLeaveToday: number;
        pendingLeaves: number;
        pendingMonetizations: number;
        departments: number;
        positions: number;
    };
    pendingLeaveRequests: {
        id: number;
        employee_name: string;
        leave_type_label: string;
        start_date: string;
        end_date: string;
        days: number;
    }[];
    pendingMonetizations: {
        id: number;
        employee_name: string;
        days: number;
    }[];
    upcomingLeaves: {
        id: number;
        employee_name: string;
        leave_type_label: string;
        start_date: string;
        end_date: string;
        days: number;
    }[];
    calendar: {
        month: string;
        monthLabel: string;
        events: { start_date: string; end_date: string; status: string }[];
        holidayDates: string[];
    };
    announcements: {
        id: number;
        title: string;
        body: string;
        is_pinned: boolean;
        author_name: string | null;
        created_at: string;
    }[];
    upcomingHolidays: { date: string; name: string; country: string }[];
    staffOptions: { id: number; name: string }[];
    leaveTypes: { value: string; label: string }[];
    stats: {
        contactRequests: number;
        newContactRequests: number;
        testimonials: number;
        publishedTestimonials: number;
        partnerLogos: number;
        activePartnerLogos: number;
        users: number;
        admins: number;
    };
    analytics: {
        viewsToday: number;
        views7d: number;
        views30d: number;
        topPages: { path: string; views: number }[];
        topReferrers: { host: string; views: number }[];
        daily: { date: string; views: number }[];
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
    },
});

const { workspace: view } = useWorkspace();

const page = usePage();
const pendingAgreements = computed<number>(
    () => (page.props.pendingAgreements as number | undefined) ?? 0,
);
const adminId = computed(() => page.props.auth?.user?.id ?? null);
const firstName = computed(
    () => page.props.auth?.user?.name?.split(' ')[0] ?? 'there',
);

const greeting = computed(() => {
    const h = new Date().getHours();

    if (h < 12) {
        return 'Good morning';
    }

    if (h < 18) {
        return 'Good afternoon';
    }

    return 'Good evening';
});

const todayLabel = new Date().toLocaleDateString('en-US', {
    weekday: 'long',
    month: 'long',
    day: 'numeric',
    year: 'numeric',
});

// --- Quick action: file a leave for self or another staff member ---
const leaveDialogOpen = ref(false);
const leaveForm = useForm({
    user_id: '' as number | '',
    leave_type: 'vacation',
    leave_type_other: '',
    start_date: '',
    end_date: '',
    reason: '',
    work_covered_by: '',
});

const openLeaveDialog = () => {
    leaveForm.reset();
    leaveForm.leave_type = 'vacation';
    leaveForm.user_id = adminId.value ?? '';
    leaveDialogOpen.value = true;
};

const closeLeaveDialog = () => {
    leaveDialogOpen.value = false;
    leaveForm.reset();
};

const submitLeave = () => {
    leaveForm.post(adminLeaveRequests.store().url, {
        preserveScroll: true,
        onSuccess: () => closeLeaveDialog(),
    });
};

// --- Helpers ---
const initials = (name: string) =>
    name
        .split(' ')
        .map((p) => p[0])
        .filter(Boolean)
        .slice(0, 2)
        .join('')
        .toUpperCase();

const avatarTone = (name: string) => {
    const tones = [
        'bg-emerald-500/15 text-emerald-700 dark:text-emerald-400',
        'bg-sky-500/15 text-sky-700 dark:text-sky-400',
        'bg-amber-500/15 text-amber-700 dark:text-amber-400',
        'bg-violet-500/15 text-violet-700 dark:text-violet-400',
        'bg-rose-500/15 text-rose-700 dark:text-rose-400',
    ];
    let hash = 0;

    for (let i = 0; i < name.length; i++) {
        hash = name.charCodeAt(i) + ((hash << 5) - hash);
    }

    return tones[Math.abs(hash) % tones.length];
};

const formatDate = (iso: string) => {
    const d = new Date(iso + 'T00:00:00');

    return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
};

const formatRange = (start: string, end: string) =>
    start === end
        ? formatDate(start)
        : `${formatDate(start)} – ${formatDate(end)}`;

// --- Mini calendar ---
const todayIso = new Date().toLocaleDateString('en-CA');
const weekdays = ['S', 'M', 'T', 'W', 'T', 'F', 'S'];

const calendarCells = computed(() => {
    const start = new Date(props.calendar.month + 'T00:00:00');
    const year = start.getFullYear();
    const monthIndex = start.getMonth();
    const firstWeekday = start.getDay();
    const daysInMonth = new Date(year, monthIndex + 1, 0).getDate();

    const cells: { date: string | null }[] = [];

    for (let i = 0; i < firstWeekday; i++) {
        cells.push({ date: null });
    }

    for (let day = 1; day <= daysInMonth; day++) {
        const mm = String(monthIndex + 1).padStart(2, '0');
        const dd = String(day).padStart(2, '0');
        cells.push({ date: `${year}-${mm}-${dd}` });
    }

    while (cells.length % 7 !== 0) {
        cells.push({ date: null });
    }

    return cells;
});

const dayHasLeave = (date: string) =>
    props.calendar.events.some(
        (e) => e.start_date <= date && date <= e.end_date,
    );

const dayIsHoliday = (date: string) =>
    props.calendar.holidayDates.includes(date);

const formatDay = (iso: string) => {
    const d = new Date(iso + 'T00:00:00');

    return d.toLocaleDateString('en-US', {
        weekday: 'short',
        month: 'short',
        day: 'numeric',
    });
};

// --- Analytics (Company Settings view) ---
const lineChart = computed(() => {
    const data = props.analytics.daily;
    const width = 700;
    const height = 160;
    const pad = 6;
    const max = Math.max(1, ...data.map((d) => d.views));
    const n = data.length;
    const xAt = (i: number) =>
        n <= 1 ? width / 2 : pad + (i / (n - 1)) * (width - pad * 2);
    const yAt = (v: number) => height - pad - (v / max) * (height - pad * 2);

    const points = data.map(
        (d, i) => `${xAt(i).toFixed(1)},${yAt(d.views).toFixed(1)}`,
    );
    const baseline = (height - pad).toFixed(1);
    const area = data.length
        ? `M ${xAt(0).toFixed(1)},${baseline} L ${points.join(' L ')} L ${xAt(n - 1).toFixed(1)},${baseline} Z`
        : '';

    return { width, height, line: points.join(' '), area };
});

const formatChartDate = (iso: string) => {
    const d = new Date(iso + 'T00:00:00');

    return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
};
</script>

<template>
    <Head title="HR Dashboard" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <!-- Pending equipment agreement alert (shown to anyone with one) -->
        <Link
            v-if="pendingAgreements > 0"
            :href="myAssets().url"
            class="group flex items-center gap-3 rounded-xl border border-amber-500/30 bg-amber-500/10 p-4 transition hover:bg-amber-500/15"
        >
            <span
                class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-amber-500/20 text-amber-600"
            >
                <FileSignature class="h-5 w-5" />
            </span>
            <div class="flex-1">
                <p class="text-sm font-semibold">
                    {{ pendingAgreements }} agreement{{
                        pendingAgreements > 1 ? 's' : ''
                    }}
                    awaiting your signature
                </p>
                <p class="text-xs text-muted-foreground">
                    Review the equipment and accounts assigned to you, then sign
                    to acknowledge.
                </p>
            </div>
            <span class="text-sm font-medium text-amber-600"
                >Review &amp; sign →</span
            >
        </Link>

        <!-- ============ HR VIEW ============ -->
        <template v-if="view === 'hr'">
            <!-- ALERT -->
            <Link
                v-if="hr.pendingLeaves > 0"
                :href="adminLeaveRequests.index().url"
                class="group flex items-center gap-3 rounded-xl border border-amber-500/30 bg-amber-500/10 p-4 transition hover:bg-amber-500/15"
            >
                <AlertCircle class="h-5 w-5 shrink-0 text-amber-600" />
                <p
                    class="text-sm font-medium text-amber-700 dark:text-amber-400"
                >
                    You have {{ hr.pendingLeaves }} leave
                    {{ hr.pendingLeaves === 1 ? 'request' : 'requests' }}
                    awaiting your approval.
                </p>
                <ChevronRight
                    class="ml-auto h-4 w-4 text-amber-600 transition group-hover:translate-x-0.5"
                />
            </Link>

            <Link
                v-if="hr.pendingMonetizations > 0"
                :href="adminLeaveMonetizations.index().url"
                class="group flex items-center gap-3 rounded-xl border border-amber-500/30 bg-amber-500/10 p-4 transition hover:bg-amber-500/15"
            >
                <Banknote class="h-5 w-5 shrink-0 text-amber-600" />
                <p
                    class="text-sm font-medium text-amber-700 dark:text-amber-400"
                >
                    You have {{ hr.pendingMonetizations }} leave cash-out
                    {{ hr.pendingMonetizations === 1 ? 'request' : 'requests' }}
                    awaiting your approval.
                </p>
                <ChevronRight
                    class="ml-auto h-4 w-4 text-amber-600 transition group-hover:translate-x-0.5"
                />
            </Link>

            <!-- GREETING -->
            <div
                class="overflow-hidden rounded-xl bg-gradient-to-r from-primary to-emerald-600 p-6 text-white shadow-sm"
            >
                <h1 class="text-2xl font-bold tracking-tight">
                    {{ greeting }}, {{ firstName }}
                </h1>
                <p class="mt-1 text-sm text-white/80">{{ todayLabel }}</p>
            </div>

            <!-- COLORED STAT CARDS -->
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <Link
                    :href="adminStaff.index().url"
                    class="group rounded-xl border border-sky-500/20 bg-gradient-to-br from-sky-500/15 to-sky-500/5 p-5 transition hover:shadow-md"
                >
                    <div class="flex items-center justify-between">
                        <div
                            class="grid h-10 w-10 place-items-center rounded-lg bg-sky-500/20 text-sky-600 dark:text-sky-400"
                        >
                            <Users class="h-5 w-5" />
                        </div>
                        <ArrowRight
                            class="h-4 w-4 text-sky-600/60 transition group-hover:translate-x-0.5"
                        />
                    </div>
                    <p class="mt-4 text-3xl font-black">{{ hr.totalStaff }}</p>
                    <p class="text-xs font-medium text-muted-foreground">
                        Total Staff · {{ hr.activeStaff }} active
                    </p>
                </Link>

                <div
                    class="rounded-xl border border-emerald-500/20 bg-gradient-to-br from-emerald-500/15 to-emerald-500/5 p-5"
                >
                    <div
                        class="grid h-10 w-10 place-items-center rounded-lg bg-emerald-500/20 text-emerald-600 dark:text-emerald-400"
                    >
                        <UserCheck class="h-5 w-5" />
                    </div>
                    <p class="mt-4 text-3xl font-black">
                        {{ hr.presentToday }}
                    </p>
                    <p class="text-xs font-medium text-muted-foreground">
                        Present Today
                    </p>
                </div>

                <div
                    class="rounded-xl border border-amber-500/20 bg-gradient-to-br from-amber-500/15 to-amber-500/5 p-5"
                >
                    <div
                        class="grid h-10 w-10 place-items-center rounded-lg bg-amber-500/20 text-amber-600 dark:text-amber-400"
                    >
                        <CalendarOff class="h-5 w-5" />
                    </div>
                    <p class="mt-4 text-3xl font-black">
                        {{ hr.onLeaveToday }}
                    </p>
                    <p class="text-xs font-medium text-muted-foreground">
                        On Leave Today
                    </p>
                </div>

                <Link
                    :href="adminLeaveRequests.index().url"
                    class="group rounded-xl border border-violet-500/20 bg-gradient-to-br from-violet-500/15 to-violet-500/5 p-5 transition hover:shadow-md"
                >
                    <div class="flex items-center justify-between">
                        <div
                            class="grid h-10 w-10 place-items-center rounded-lg bg-violet-500/20 text-violet-600 dark:text-violet-400"
                        >
                            <ClipboardCheck class="h-5 w-5" />
                        </div>
                        <ArrowRight
                            class="h-4 w-4 text-violet-600/60 transition group-hover:translate-x-0.5"
                        />
                    </div>
                    <p class="mt-4 text-3xl font-black">
                        {{ hr.pendingLeaves }}
                    </p>
                    <p class="text-xs font-medium text-muted-foreground">
                        Pending Leaves
                    </p>
                </Link>
            </div>

            <!-- 2 ACTION TABS -->
            <div class="grid gap-4 sm:grid-cols-2">
                <button
                    type="button"
                    class="group flex items-center gap-4 rounded-xl border border-primary/20 bg-gradient-to-br from-primary/10 to-transparent p-5 text-left transition hover:border-primary/40 hover:shadow-md"
                    @click="openLeaveDialog"
                >
                    <div
                        class="grid h-11 w-11 shrink-0 place-items-center rounded-lg bg-primary text-primary-foreground"
                    >
                        <CalendarPlus class="h-5 w-5" />
                    </div>
                    <div class="min-w-0">
                        <p class="font-semibold">Request Leave</p>
                        <p class="text-xs text-muted-foreground">
                            File for yourself or a staff member
                        </p>
                    </div>
                    <ArrowRight
                        class="ml-auto h-4 w-4 text-muted-foreground transition group-hover:translate-x-0.5"
                    />
                </button>

                <Link
                    :href="adminStaff.index().url"
                    class="group flex items-center gap-4 rounded-xl border border-sky-500/20 bg-gradient-to-br from-sky-500/10 to-transparent p-5 transition hover:border-sky-500/40 hover:shadow-md"
                >
                    <div
                        class="grid h-11 w-11 shrink-0 place-items-center rounded-lg bg-sky-500 text-white"
                    >
                        <UserPlus class="h-5 w-5" />
                    </div>
                    <div class="min-w-0">
                        <p class="font-semibold">Add Employee</p>
                        <p class="text-xs text-muted-foreground">
                            Onboard a new team member
                        </p>
                    </div>
                    <ArrowRight
                        class="ml-auto h-4 w-4 text-muted-foreground transition group-hover:translate-x-0.5"
                    />
                </Link>
            </div>

            <!-- UPCOMING LEAVES -->
            <div
                class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
            >
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <div
                            class="grid h-8 w-8 place-items-center rounded-lg bg-primary/10 text-primary"
                        >
                            <CalendarClock class="h-4 w-4" />
                        </div>
                        <p
                            class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                        >
                            Upcoming Leaves
                        </p>
                    </div>
                    <Link
                        :href="leaveCalendar().url"
                        class="text-xs font-medium text-primary hover:underline"
                    >
                        Calendar
                    </Link>
                </div>

                <div
                    v-if="upcomingLeaves.length === 0"
                    class="mt-6 py-6 text-center text-sm text-muted-foreground"
                >
                    No upcoming approved leaves.
                </div>
                <ul
                    v-else
                    class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3"
                >
                    <li
                        v-for="leave in upcomingLeaves"
                        :key="leave.id"
                        class="flex items-center gap-3 rounded-lg border border-sidebar-border/60 p-3"
                    >
                        <span
                            :class="[
                                'grid h-9 w-9 shrink-0 place-items-center rounded-full text-xs font-bold',
                                avatarTone(leave.employee_name),
                            ]"
                        >
                            {{ initials(leave.employee_name) }}
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium">
                                {{ leave.employee_name }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                {{
                                    formatRange(
                                        leave.start_date,
                                        leave.end_date,
                                    )
                                }}
                            </p>
                        </div>
                    </li>
                </ul>
            </div>

            <!-- ACTION TO DO + SMALL CALENDAR -->
            <div class="grid gap-4 lg:grid-cols-3">
                <div
                    class="rounded-xl border border-sidebar-border/70 bg-card p-5 lg:col-span-2 dark:border-sidebar-border"
                >
                    <div class="flex items-center justify-between">
                        <p
                            class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                        >
                            Action To Do
                        </p>
                        <Link
                            :href="adminLeaveRequests.index().url"
                            class="text-xs font-medium text-primary hover:underline"
                        >
                            View all
                        </Link>
                    </div>

                    <div
                        v-if="
                            pendingLeaveRequests.length === 0 &&
                            pendingMonetizations.length === 0
                        "
                        class="mt-6 py-8 text-center text-sm text-muted-foreground"
                    >
                        Nothing needs your attention. You're all caught up.
                    </div>
                    <ul
                        v-if="pendingLeaveRequests.length > 0"
                        class="mt-3 divide-y divide-sidebar-border/60"
                    >
                        <li
                            v-for="leave in pendingLeaveRequests"
                            :key="leave.id"
                            class="flex items-center gap-3 py-3"
                        >
                            <span
                                :class="[
                                    'grid h-9 w-9 shrink-0 place-items-center rounded-full text-xs font-bold',
                                    avatarTone(leave.employee_name),
                                ]"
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
                                </p>
                            </div>
                            <Link
                                :href="adminLeaveRequests.index().url"
                                class="shrink-0 rounded-md border border-input px-3 py-1.5 text-xs font-medium transition hover:bg-accent"
                            >
                                Review
                            </Link>
                        </li>
                    </ul>
                    <ul
                        v-if="pendingMonetizations.length > 0"
                        class="divide-y divide-sidebar-border/60"
                        :class="pendingLeaveRequests.length > 0 ? '' : 'mt-3'"
                    >
                        <li
                            v-for="item in pendingMonetizations"
                            :key="item.id"
                            class="flex items-center gap-3 py-3"
                        >
                            <span
                                class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-primary/10 text-primary"
                            >
                                <Banknote class="h-4 w-4" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium">
                                    {{ item.employee_name }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    Cash-out · {{ item.days }}
                                    {{ item.days === 1 ? 'day' : 'days' }}
                                </p>
                            </div>
                            <Link
                                :href="adminLeaveMonetizations.index().url"
                                class="shrink-0 rounded-md border border-input px-3 py-1.5 text-xs font-medium transition hover:bg-accent"
                            >
                                Review
                            </Link>
                        </li>
                    </ul>
                </div>

                <!-- SMALL CALENDAR -->
                <div
                    class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
                >
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-semibold">
                            {{ calendar.monthLabel }}
                        </p>
                        <Link
                            :href="leaveCalendar().url"
                            class="text-xs font-medium text-primary hover:underline"
                        >
                            Open
                        </Link>
                    </div>
                    <div
                        class="mt-3 grid grid-cols-7 gap-1 text-center text-[10px] font-semibold text-muted-foreground"
                    >
                        <span v-for="(d, i) in weekdays" :key="i">{{ d }}</span>
                    </div>
                    <div class="mt-1 grid grid-cols-7 gap-1">
                        <div
                            v-for="(cell, i) in calendarCells"
                            :key="i"
                            class="relative aspect-square"
                        >
                            <div
                                v-if="cell.date"
                                :class="[
                                    'grid h-full w-full place-items-center rounded-md text-xs',
                                    cell.date === todayIso
                                        ? 'bg-primary font-bold text-primary-foreground'
                                        : dayIsHoliday(cell.date)
                                          ? 'font-semibold text-rose-600'
                                          : 'text-foreground',
                                ]"
                            >
                                {{ Number(cell.date.slice(8, 10)) }}
                                <span
                                    v-if="
                                        dayHasLeave(cell.date) &&
                                        cell.date !== todayIso
                                    "
                                    class="absolute bottom-1 h-1 w-1 rounded-full bg-primary"
                                ></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ANNOUNCEMENTS + UPCOMING HOLIDAYS -->
            <div class="grid gap-4 lg:grid-cols-2">
                <div
                    class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
                >
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <div
                                class="grid h-8 w-8 place-items-center rounded-lg bg-amber-500/15 text-amber-600 dark:text-amber-400"
                            >
                                <Megaphone class="h-4 w-4" />
                            </div>
                            <p
                                class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                            >
                                Announcements
                            </p>
                        </div>
                        <Link
                            :href="adminAnnouncements.index().url"
                            class="text-xs font-medium text-primary hover:underline"
                        >
                            Manage
                        </Link>
                    </div>
                    <div
                        v-if="announcements.length === 0"
                        class="mt-4 py-6 text-center text-sm text-muted-foreground"
                    >
                        No announcements posted yet.
                    </div>
                    <ul v-else class="mt-3 divide-y divide-sidebar-border/60">
                        <li
                            v-for="announcement in announcements"
                            :key="announcement.id"
                            class="py-3 first:pt-0"
                        >
                            <div class="flex items-center gap-2">
                                <Pin
                                    v-if="announcement.is_pinned"
                                    class="h-3.5 w-3.5 text-primary"
                                />
                                <p class="font-medium">
                                    {{ announcement.title }}
                                </p>
                                <span class="text-xs text-muted-foreground">
                                    · {{ announcement.created_at }}
                                </span>
                            </div>
                            <p
                                class="mt-1 line-clamp-2 text-sm text-muted-foreground"
                            >
                                {{ announcement.body }}
                            </p>
                        </li>
                    </ul>
                </div>

                <!-- UPCOMING HOLIDAYS -->
                <div
                    class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
                >
                    <div class="flex items-center gap-2">
                        <div
                            class="grid h-8 w-8 place-items-center rounded-lg bg-rose-500/15 text-rose-600 dark:text-rose-400"
                        >
                            <CalendarClock class="h-4 w-4" />
                        </div>
                        <p
                            class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                        >
                            Upcoming Holidays
                        </p>
                    </div>
                    <div
                        v-if="upcomingHolidays.length === 0"
                        class="mt-4 py-6 text-center text-sm text-muted-foreground"
                    >
                        No upcoming holidays.
                    </div>
                    <ul v-else class="mt-3 divide-y divide-sidebar-border/60">
                        <li
                            v-for="(holiday, i) in upcomingHolidays"
                            :key="i"
                            class="flex items-center justify-between gap-3 py-2.5 first:pt-0"
                        >
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium">
                                    {{ holiday.name }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    {{ formatDay(holiday.date) }}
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
        </template>

        <!-- ============ RECRUITMENT VIEW ============ -->
        <template v-else-if="view === 'recruitment'">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Recruitment</h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Job postings, applicants, and hiring pipeline.
                </p>
            </div>

            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                <Link
                    :href="adminCareers.index().url"
                    class="group rounded-xl border border-indigo-500/20 bg-gradient-to-br from-indigo-500/15 to-indigo-500/5 p-5 transition hover:shadow-md"
                >
                    <div class="flex items-center justify-between">
                        <div
                            class="grid h-10 w-10 place-items-center rounded-lg bg-indigo-500/20 text-indigo-600 dark:text-indigo-400"
                        >
                            <Briefcase class="h-5 w-5" />
                        </div>
                        <ArrowRight
                            class="h-4 w-4 text-indigo-600/60 transition group-hover:translate-x-0.5"
                        />
                    </div>
                    <p class="mt-4 text-3xl font-black">
                        {{ recruitment.openPostings }}
                    </p>
                    <p class="text-xs font-medium text-muted-foreground">
                        Open Postings · {{ recruitment.totalPostings }} total
                    </p>
                </Link>

                <Link
                    :href="adminApplications.index().url"
                    class="group rounded-xl border border-sky-500/20 bg-gradient-to-br from-sky-500/15 to-sky-500/5 p-5 transition hover:shadow-md"
                >
                    <div class="flex items-center justify-between">
                        <div
                            class="grid h-10 w-10 place-items-center rounded-lg bg-sky-500/20 text-sky-600 dark:text-sky-400"
                        >
                            <FileText class="h-5 w-5" />
                        </div>
                        <ArrowRight
                            class="h-4 w-4 text-sky-600/60 transition group-hover:translate-x-0.5"
                        />
                    </div>
                    <p class="mt-4 text-3xl font-black">
                        {{ recruitment.totalApplications }}
                    </p>
                    <p class="text-xs font-medium text-muted-foreground">
                        Total Applications
                    </p>
                </Link>

                <Link
                    :href="adminApplications.index().url"
                    class="group rounded-xl border border-amber-500/20 bg-gradient-to-br from-amber-500/15 to-amber-500/5 p-5 transition hover:shadow-md"
                >
                    <div class="flex items-center justify-between">
                        <div
                            class="grid h-10 w-10 place-items-center rounded-lg bg-amber-500/20 text-amber-600 dark:text-amber-400"
                        >
                            <Sparkles class="h-5 w-5" />
                        </div>
                        <ArrowRight
                            class="h-4 w-4 text-amber-600/60 transition group-hover:translate-x-0.5"
                        />
                    </div>
                    <p class="mt-4 text-3xl font-black">
                        {{ recruitment.newApplications }}
                    </p>
                    <p class="text-xs font-medium text-muted-foreground">
                        New · awaiting review
                    </p>
                </Link>

                <Link
                    :href="adminApplications.index().url"
                    class="group rounded-xl border border-emerald-500/20 bg-gradient-to-br from-emerald-500/15 to-emerald-500/5 p-5 transition hover:shadow-md"
                >
                    <div class="flex items-center justify-between">
                        <div
                            class="grid h-10 w-10 place-items-center rounded-lg bg-emerald-500/20 text-emerald-600 dark:text-emerald-400"
                        >
                            <UserCheck class="h-5 w-5" />
                        </div>
                        <ArrowRight
                            class="h-4 w-4 text-emerald-600/60 transition group-hover:translate-x-0.5"
                        />
                    </div>
                    <p class="mt-4 text-3xl font-black">
                        {{ recruitment.shortlisted }}
                    </p>
                    <p class="text-xs font-medium text-muted-foreground">
                        Shortlisted
                    </p>
                </Link>
            </div>

            <!-- RECENT APPLICATIONS -->
            <div
                class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
            >
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <FileText class="h-5 w-5 text-primary" />
                        <h2 class="text-lg font-bold tracking-tight">
                            Recent Applications
                        </h2>
                    </div>
                    <Link
                        :href="adminApplications.index().url"
                        class="flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                    >
                        View all
                        <ChevronRight class="h-3.5 w-3.5" />
                    </Link>
                </div>

                <div
                    v-if="recruitment.recentApplications.length === 0"
                    class="mt-6 py-8 text-center text-sm text-muted-foreground"
                >
                    No applications received yet.
                </div>
                <ul v-else class="mt-3 divide-y divide-sidebar-border/60">
                    <li
                        v-for="application in recruitment.recentApplications"
                        :key="application.id"
                    >
                        <Link
                            :href="adminApplications.show(application.id).url"
                            class="flex items-center gap-3 py-3 transition hover:opacity-80"
                        >
                            <div
                                class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-primary/10 text-xs font-bold text-primary"
                            >
                                {{ application.full_name.charAt(0) }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold">
                                    {{ application.full_name }}
                                </p>
                                <p
                                    class="truncate text-xs text-muted-foreground"
                                >
                                    {{
                                        application.posting_title ??
                                        'Unknown posting'
                                    }}
                                    <template v-if="application.created_at">
                                        · {{ application.created_at }}
                                    </template>
                                </p>
                            </div>
                            <span
                                v-if="application.fit_score !== null"
                                class="shrink-0 rounded-full bg-amber-500/10 px-2 py-0.5 text-[10px] font-semibold text-amber-600 dark:text-amber-400"
                            >
                                Fit {{ application.fit_score }}
                            </span>
                            <span
                                class="shrink-0 rounded-full bg-muted px-2 py-0.5 text-[10px] font-semibold text-muted-foreground"
                            >
                                {{ application.status_label }}
                            </span>
                        </Link>
                    </li>
                </ul>
            </div>
        </template>

        <!-- ============ COMPANY SETTINGS VIEW ============ -->
        <template v-else>
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    Company Settings
                </h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Marketing site content, leads, and traffic.
                </p>
            </div>

            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                <Link
                    :href="adminContactRequests.index().url"
                    class="group rounded-xl border border-sky-500/20 bg-gradient-to-br from-sky-500/15 to-sky-500/5 p-5 transition hover:shadow-md"
                >
                    <div class="flex items-center justify-between">
                        <div
                            class="grid h-10 w-10 place-items-center rounded-lg bg-sky-500/20 text-sky-600 dark:text-sky-400"
                        >
                            <Mail class="h-5 w-5" />
                        </div>
                        <ArrowRight
                            class="h-4 w-4 text-sky-600/60 transition group-hover:translate-x-0.5"
                        />
                    </div>
                    <p class="mt-4 text-3xl font-black">
                        {{ stats.contactRequests }}
                    </p>
                    <p class="text-xs font-medium text-muted-foreground">
                        Contact Requests · {{ stats.newContactRequests }} new
                    </p>
                </Link>

                <Link
                    :href="adminTestimonials.index().url"
                    class="group rounded-xl border border-amber-500/20 bg-gradient-to-br from-amber-500/15 to-amber-500/5 p-5 transition hover:shadow-md"
                >
                    <div class="flex items-center justify-between">
                        <div
                            class="grid h-10 w-10 place-items-center rounded-lg bg-amber-500/20 text-amber-600 dark:text-amber-400"
                        >
                            <MessageSquareQuote class="h-5 w-5" />
                        </div>
                        <ArrowRight
                            class="h-4 w-4 text-amber-600/60 transition group-hover:translate-x-0.5"
                        />
                    </div>
                    <p class="mt-4 text-3xl font-black">
                        {{ stats.testimonials }}
                    </p>
                    <p class="text-xs font-medium text-muted-foreground">
                        Testimonials ·
                        {{ stats.publishedTestimonials }} published
                    </p>
                </Link>

                <Link
                    :href="adminPartnerLogos.index().url"
                    class="group rounded-xl border border-violet-500/20 bg-gradient-to-br from-violet-500/15 to-violet-500/5 p-5 transition hover:shadow-md"
                >
                    <div class="flex items-center justify-between">
                        <div
                            class="grid h-10 w-10 place-items-center rounded-lg bg-violet-500/20 text-violet-600 dark:text-violet-400"
                        >
                            <Image class="h-5 w-5" />
                        </div>
                        <ArrowRight
                            class="h-4 w-4 text-violet-600/60 transition group-hover:translate-x-0.5"
                        />
                    </div>
                    <p class="mt-4 text-3xl font-black">
                        {{ stats.partnerLogos }}
                    </p>
                    <p class="text-xs font-medium text-muted-foreground">
                        Partner Logos · {{ stats.activePartnerLogos }} active
                    </p>
                </Link>

                <Link
                    :href="adminUsers.index().url"
                    class="group rounded-xl border border-emerald-500/20 bg-gradient-to-br from-emerald-500/15 to-emerald-500/5 p-5 transition hover:shadow-md"
                >
                    <div class="flex items-center justify-between">
                        <div
                            class="grid h-10 w-10 place-items-center rounded-lg bg-emerald-500/20 text-emerald-600 dark:text-emerald-400"
                        >
                            <Users class="h-5 w-5" />
                        </div>
                        <ArrowRight
                            class="h-4 w-4 text-emerald-600/60 transition group-hover:translate-x-0.5"
                        />
                    </div>
                    <p class="mt-4 text-3xl font-black">{{ stats.users }}</p>
                    <p class="text-xs font-medium text-muted-foreground">
                        Users · {{ stats.admins }} admin{{
                            stats.admins === 1 ? '' : 's'
                        }}
                    </p>
                </Link>
            </div>

            <!-- ANALYTICS -->
            <div class="mt-2">
                <div class="flex items-center gap-2">
                    <BarChart3 class="h-5 w-5 text-primary" />
                    <h2 class="text-lg font-bold tracking-tight">
                        Website Traffic
                    </h2>
                </div>
                <p class="mt-1 text-sm text-muted-foreground">
                    Self-hosted pageview tracking. For deeper insights, open
                    Google Analytics.
                </p>
            </div>

            <div class="grid gap-4 md:grid-cols-3">
                <div
                    class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
                >
                    <TrendingUp class="h-5 w-5 text-primary" />
                    <p
                        class="mt-4 text-xs font-bold tracking-wider text-muted-foreground uppercase"
                    >
                        Views Today
                    </p>
                    <p class="mt-2 text-3xl font-black">
                        {{ analytics.viewsToday.toLocaleString() }}
                    </p>
                </div>
                <div
                    class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
                >
                    <TrendingUp class="h-5 w-5 text-primary" />
                    <p
                        class="mt-4 text-xs font-bold tracking-wider text-muted-foreground uppercase"
                    >
                        Last 7 Days
                    </p>
                    <p class="mt-2 text-3xl font-black">
                        {{ analytics.views7d.toLocaleString() }}
                    </p>
                </div>
                <div
                    class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
                >
                    <TrendingUp class="h-5 w-5 text-primary" />
                    <p
                        class="mt-4 text-xs font-bold tracking-wider text-muted-foreground uppercase"
                    >
                        Last 30 Days
                    </p>
                    <p class="mt-2 text-3xl font-black">
                        {{ analytics.views30d.toLocaleString() }}
                    </p>
                </div>
            </div>

            <div
                class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
            >
                <p
                    class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                >
                    Daily Pageviews — Last 30 Days
                </p>
                <div
                    v-if="analytics.views30d === 0"
                    class="mt-6 py-8 text-center text-sm text-muted-foreground"
                >
                    No pageviews recorded yet.
                </div>
                <div v-else class="mt-4">
                    <svg
                        :viewBox="`0 0 ${lineChart.width} ${lineChart.height}`"
                        preserveAspectRatio="none"
                        class="h-44 w-full"
                    >
                        <path :d="lineChart.area" class="fill-primary/10" />
                        <polyline
                            :points="lineChart.line"
                            class="fill-none stroke-primary"
                            stroke-width="2"
                            stroke-linejoin="round"
                            stroke-linecap="round"
                            vector-effect="non-scaling-stroke"
                        />
                    </svg>
                    <div
                        class="mt-2 flex justify-between text-xs text-muted-foreground"
                    >
                        <span>{{
                            formatChartDate(analytics.daily[0].date)
                        }}</span>
                        <span>
                            {{
                                formatChartDate(
                                    analytics.daily[analytics.daily.length - 1]
                                        .date,
                                )
                            }}
                        </span>
                    </div>
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div
                    class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
                >
                    <p
                        class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                    >
                        Top Pages — Last 30 Days
                    </p>
                    <div
                        v-if="analytics.topPages.length === 0"
                        class="mt-4 py-6 text-center text-sm text-muted-foreground"
                    >
                        No data yet
                    </div>
                    <ul v-else class="mt-4 space-y-2">
                        <li
                            v-for="pageStat in analytics.topPages"
                            :key="pageStat.path"
                            class="flex items-center justify-between gap-3 text-sm"
                        >
                            <span class="truncate font-mono text-xs">{{
                                pageStat.path
                            }}</span>
                            <span class="font-bold tabular-nums">{{
                                pageStat.views.toLocaleString()
                            }}</span>
                        </li>
                    </ul>
                </div>

                <div
                    class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
                >
                    <p
                        class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                    >
                        Top Referrers — Last 30 Days
                    </p>
                    <div
                        v-if="analytics.topReferrers.length === 0"
                        class="mt-4 py-6 text-center text-sm text-muted-foreground"
                    >
                        No external referrers yet
                    </div>
                    <ul v-else class="mt-4 space-y-2">
                        <li
                            v-for="ref in analytics.topReferrers"
                            :key="ref.host"
                            class="flex items-center justify-between gap-3 text-sm"
                        >
                            <span class="truncate">{{ ref.host }}</span>
                            <span class="font-bold tabular-nums">{{
                                ref.views.toLocaleString()
                            }}</span>
                        </li>
                    </ul>
                </div>
            </div>
        </template>

        <!-- Request Leave dialog (self or other staff) -->
        <Dialog
            :open="leaveDialogOpen"
            @update:open="
                (v) => (v ? (leaveDialogOpen = true) : closeLeaveDialog())
            "
        >
            <DialogContent class="sm:max-w-xl">
                <form class="space-y-5" @submit.prevent="submitLeave">
                    <DialogHeader>
                        <DialogTitle>File a Leave Application</DialogTitle>
                        <DialogDescription>
                            Submit a leave request for yourself or another staff
                            member.
                        </DialogDescription>
                    </DialogHeader>

                    <div>
                        <label class="text-sm font-medium" for="leave_user">
                            Employee
                        </label>
                        <Select v-model="leaveForm.user_id">
                            <SelectTrigger id="leave_user" class="mt-2 w-full">
                                <SelectValue placeholder="Select employee" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="option in staffOptions"
                                    :key="option.id"
                                    :value="option.id"
                                >
                                    {{
                                        option.id === adminId
                                            ? `${option.name} (Myself)`
                                            : option.name
                                    }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError
                            class="mt-2"
                            :message="leaveForm.errors.user_id"
                        />
                    </div>

                    <div>
                        <label class="text-sm font-medium" for="leave_type">
                            Type of Leave
                        </label>
                        <Select v-model="leaveForm.leave_type">
                            <SelectTrigger id="leave_type" class="mt-2 w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="type in leaveTypes"
                                    :key="type.value"
                                    :value="type.value"
                                >
                                    {{ type.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div v-if="leaveForm.leave_type === 'others'">
                        <label
                            class="text-sm font-medium"
                            for="leave_type_other"
                        >
                            Please specify
                        </label>
                        <Input
                            id="leave_type_other"
                            v-model="leaveForm.leave_type_other"
                            class="mt-2"
                        />
                        <InputError
                            class="mt-2"
                            :message="leaveForm.errors.leave_type_other"
                        />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label
                                class="text-sm font-medium"
                                for="leave_start"
                            >
                                From
                            </label>
                            <Input
                                id="leave_start"
                                v-model="leaveForm.start_date"
                                type="date"
                                class="mt-2"
                            />
                            <InputError
                                class="mt-2"
                                :message="leaveForm.errors.start_date"
                            />
                        </div>
                        <div>
                            <label class="text-sm font-medium" for="leave_end">
                                To
                            </label>
                            <Input
                                id="leave_end"
                                v-model="leaveForm.end_date"
                                type="date"
                                class="mt-2"
                            />
                            <InputError
                                class="mt-2"
                                :message="leaveForm.errors.end_date"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="text-sm font-medium" for="leave_reason">
                            Reason
                        </label>
                        <textarea
                            id="leave_reason"
                            v-model="leaveForm.reason"
                            rows="3"
                            class="mt-2 flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                        ></textarea>
                        <InputError
                            class="mt-2"
                            :message="leaveForm.errors.reason"
                        />
                    </div>

                    <div>
                        <label class="text-sm font-medium" for="leave_covered">
                            Work Covered By
                        </label>
                        <Input
                            id="leave_covered"
                            v-model="leaveForm.work_covered_by"
                            class="mt-2"
                        />
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="closeLeaveDialog"
                        >
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="leaveForm.processing">
                            {{ leaveForm.processing ? 'Filing...' : 'Submit' }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
