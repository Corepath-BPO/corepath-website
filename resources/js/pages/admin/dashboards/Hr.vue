<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    Banknote,
    CalendarClock,
    CalendarDays,
    CalendarOff,
    CalendarPlus,
    ClipboardCheck,
    FileClock,
    FileSignature,
    FileText,
    UserCheck,
    UserPlus,
    Users,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import HrAnalyticsPanel from '@/components/analytics/HrAnalyticsPanel.vue';
import type { Analytics } from '@/components/analytics/HrAnalyticsPanel.vue';
import InputError from '@/components/InputError.vue';
import StaffAvatar from '@/components/StaffAvatar.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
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
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import * as adminChangeRequests from '@/routes/admin/change-requests';
import { dashboard as hrDashboard } from '@/routes/admin/hr';
import * as adminJobDescriptions from '@/routes/admin/job-descriptions';
import * as adminLeaveMonetizations from '@/routes/admin/leave-monetizations';
import * as adminLeaveRequests from '@/routes/admin/leave-requests';
import * as adminStaff from '@/routes/admin/staff';

type Celebration = {
    id: number;
    name: string | null;
    photo: string | null;
    day: string | null;
    is_today?: boolean;
    years?: number;
};

const props = defineProps<{
    analytics: Analytics;
    departmentOptions: { value: string; label: string }[];
    hr: {
        totalStaff: number;
        activeStaff: number;
        presentToday: number;
        onLeaveToday: number;
        pendingLeaves: number;
        pendingMonetizations: number;
        pendingChangeRequests: number;
        departments: number;
        positions: number;
    };
    attention: {
        pendingLeaves: number;
        pendingMonetizations: number;
        pendingChangeRequests: number;
        missingJobDescription: number;
        awaitingDeclaration: number;
        notOnboarded: number;
    };
    celebrations: {
        birthdays: Celebration[];
        anniversaries: Celebration[];
    };
    upcomingHolidays: { date: string; name: string; country: string }[];
    staffOptions: { id: number; name: string }[];
    leaveTypes: { value: string; label: string }[];
    dayPortions: { value: string; label: string; day_value: number }[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Human Resources', href: hrDashboard() }],
    },
});

/**
 * The queues with something in them, in the order HR works through them.
 * A row with a count of zero is noise, so it is not rendered at all.
 */
const outstanding = computed(() =>
    [
        {
            label: 'Leave requests',
            hint: 'Waiting on a decision',
            count: props.attention.pendingLeaves,
            href: adminLeaveRequests.index().url,
            icon: ClipboardCheck,
        },
        {
            label: 'Cash-out requests',
            hint: 'Leave credits waiting to be converted',
            count: props.attention.pendingMonetizations,
            href: adminLeaveMonetizations.index().url,
            icon: Banknote,
        },
        {
            label: 'Correction requests',
            hint: 'Staff asking to change a declared 201 file',
            count: props.attention.pendingChangeRequests,
            href: adminChangeRequests.index().url,
            icon: FileClock,
        },
        // Each of these lands on a list already narrowed to the staff being
        // counted. Sending the reader to the unfiltered page left them holding
        // a number and no way to find out who it was about.
        {
            label: 'Missing job descriptions',
            hint: 'Nothing written or uploaded for these staff',
            count: props.attention.missingJobDescription,
            href: adminJobDescriptions.index({ query: { missing: 1 } }).url,
            icon: FileText,
        },
        {
            label: 'Awaiting declaration',
            hint: 'Asked to declare their 201 file and have not',
            count: props.attention.awaitingDeclaration,
            href: adminStaff.index({
                query: { filter: 'awaiting-declaration' },
            }).url,
            icon: FileSignature,
        },
        {
            label: 'Never onboarded',
            hint: 'Accounts created but never signed in',
            count: props.attention.notOnboarded,
            href: adminStaff.index({ query: { filter: 'not-onboarded' } }).url,
            icon: UserPlus,
        },
    ].filter((item) => item.count > 0),
);

const formatDay = (iso: string) => {
    const d = new Date(iso + 'T00:00:00');

    return d.toLocaleDateString('en-US', {
        weekday: 'short',
        month: 'short',
        day: 'numeric',
    });
};

const page = usePage();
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

/** Tab values that render an analytics section; the order matches the tab list. */
const analyticsSections = ['workforce', 'attendance', 'leave', 'pay'] as const;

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
    day_portion: 'whole_day',
    reason: '',
    work_covered_by: '',
});

/**
 * A half day is anchored to one date, so the portion is only offered while
 * the range is a single day -- and reset the moment it stops being one, or a
 * range silently carries a morning-only portion the server will reject.
 */
const leaveIsSingleDay = computed(
    () =>
        leaveForm.start_date !== '' &&
        leaveForm.start_date === leaveForm.end_date,
);

watch(leaveIsSingleDay, (single) => {
    if (!single) {
        leaveForm.day_portion = 'whole_day';
    }
});

const openLeaveDialog = () => {
    leaveForm.reset();
    leaveForm.leave_type = 'vacation';
    leaveForm.day_portion = 'whole_day';
    leaveForm.user_id = adminId.value ?? '';
    leaveDialogOpen.value = true;
};

const closeLeaveDialog = () => {
    leaveDialogOpen.value = false;
    leaveForm.reset();
    leaveForm.day_portion = 'whole_day';
};

const submitLeave = () => {
    leaveForm.post(adminLeaveRequests.store().url, {
        preserveScroll: true,
        onSuccess: () => closeLeaveDialog(),
    });
};
</script>

<template>
    <Head title="HR Dashboard" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <!-- GREETING -->
        <div
            class="overflow-hidden rounded-xl bg-gradient-to-r from-primary to-emerald-600 p-6 text-white shadow-sm"
        >
            <h1 class="text-2xl font-bold tracking-tight">
                {{ greeting }}, {{ firstName }}
            </h1>
            <p class="mt-1 text-sm text-white/80">
                Here's what's happening across your team today.
            </p>
        </div>

        <Tabs default-value="file" class="flex flex-1 flex-col gap-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <!--
                    Analytics is split across four inline tabs rather than one
                    long scroll: every chart on one page pushed pay and leave
                    below several screens of demographics.
                -->
                <TabsList>
                    <TabsTrigger value="file">Dashboard</TabsTrigger>
                    <TabsTrigger value="workforce">Workforce</TabsTrigger>
                    <TabsTrigger value="attendance">Attendance</TabsTrigger>
                    <TabsTrigger value="leave">Leave</TabsTrigger>
                    <TabsTrigger value="pay">Pay</TabsTrigger>
                </TabsList>
                <Badge variant="secondary" class="gap-1.5 px-3 py-1.5">
                    <CalendarDays class="text-muted-foreground" />
                    {{ todayLabel }}
                </Badge>
            </div>

            <TabsContent value="file" class="flex flex-col gap-6">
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
                        <p class="mt-4 text-3xl font-black">
                            {{ hr.totalStaff }}
                        </p>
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

                <!-- NEEDS ATTENTION -->
                <div class="grid gap-4 lg:grid-cols-2">
                    <Card class="gap-0 p-5">
                        <p
                            class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                        >
                            Needs Attention
                        </p>

                        <div
                            v-if="outstanding.length === 0"
                            class="mt-6 py-8 text-center text-sm text-muted-foreground"
                        >
                            Every queue is empty. You're all caught up.
                        </div>
                        <ul
                            v-else
                            class="mt-3 divide-y divide-sidebar-border/60"
                        >
                            <li
                                v-for="item in outstanding"
                                :key="item.label"
                                class="py-3"
                            >
                                <Link
                                    :href="item.href"
                                    class="group flex items-center gap-3"
                                >
                                    <span
                                        class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-primary/10 text-primary"
                                    >
                                        <component
                                            :is="item.icon"
                                            class="h-4 w-4"
                                        />
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <p
                                            class="truncate text-sm font-medium group-hover:underline"
                                        >
                                            {{ item.label }}
                                        </p>
                                        <p
                                            class="text-xs text-muted-foreground"
                                        >
                                            {{ item.hint }}
                                        </p>
                                    </div>
                                    <span
                                        class="shrink-0 rounded-full bg-amber-500 px-2 py-0.5 text-xs font-semibold text-white"
                                    >
                                        {{ item.count }}
                                    </span>
                                </Link>
                            </li>
                        </ul>
                    </Card>

                    <!-- THIS MONTH -->
                    <Card class="gap-0 p-5">
                        <p
                            class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                        >
                            This Month
                        </p>

                        <div
                            v-if="
                                celebrations.birthdays.length === 0 &&
                                celebrations.anniversaries.length === 0
                            "
                            class="mt-6 py-8 text-center text-sm text-muted-foreground"
                        >
                            No birthdays or work anniversaries this month.
                        </div>

                        <template v-else>
                            <div
                                v-if="celebrations.birthdays.length > 0"
                                class="mt-4"
                            >
                                <p
                                    class="text-xs font-semibold text-muted-foreground"
                                >
                                    Birthdays
                                </p>
                                <ul class="mt-2 grid gap-2">
                                    <li
                                        v-for="person in celebrations.birthdays"
                                        :key="`b-${person.id}`"
                                        class="flex items-center gap-3"
                                    >
                                        <StaffAvatar
                                            :name="person.name"
                                            :photo="person.photo"
                                            size="size-8"
                                        />
                                        <p
                                            class="min-w-0 flex-1 truncate text-sm"
                                        >
                                            {{ person.name }}
                                        </p>
                                        <span
                                            :class="[
                                                'shrink-0 text-xs',
                                                person.is_today
                                                    ? 'font-semibold text-primary'
                                                    : 'text-muted-foreground',
                                            ]"
                                        >
                                            {{
                                                person.is_today
                                                    ? 'Today'
                                                    : person.day
                                            }}
                                        </span>
                                    </li>
                                </ul>
                            </div>

                            <div
                                v-if="celebrations.anniversaries.length > 0"
                                class="mt-5"
                            >
                                <p
                                    class="text-xs font-semibold text-muted-foreground"
                                >
                                    Work anniversaries
                                </p>
                                <ul class="mt-2 grid gap-2">
                                    <li
                                        v-for="person in celebrations.anniversaries"
                                        :key="`a-${person.id}`"
                                        class="flex items-center gap-3"
                                    >
                                        <StaffAvatar
                                            :name="person.name"
                                            :photo="person.photo"
                                            size="size-8"
                                        />
                                        <p
                                            class="min-w-0 flex-1 truncate text-sm"
                                        >
                                            {{ person.name }}
                                        </p>
                                        <span
                                            class="shrink-0 text-xs text-muted-foreground"
                                        >
                                            {{ person.years }}
                                            {{
                                                person.years === 1
                                                    ? 'year'
                                                    : 'years'
                                            }}
                                            · {{ person.day }}
                                        </span>
                                    </li>
                                </ul>
                            </div>
                        </template>
                    </Card>
                </div>

                <!-- UPCOMING HOLIDAYS -->
                <div class="grid gap-4">
                    <Card class="gap-0 p-5">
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
                        <ul
                            v-else
                            class="mt-3 divide-y divide-sidebar-border/60"
                        >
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

                <!-- Request Leave dialog (self or other staff) -->
                <Dialog
                    :open="leaveDialogOpen"
                    @update:open="
                        (v) =>
                            v ? (leaveDialogOpen = true) : closeLeaveDialog()
                    "
                >
                    <DialogContent class="sm:max-w-xl">
                        <form class="space-y-5" @submit.prevent="submitLeave">
                            <DialogHeader>
                                <DialogTitle
                                    >File a Leave Application</DialogTitle
                                >
                                <DialogDescription>
                                    Submit a leave request for yourself or
                                    another staff member.
                                </DialogDescription>
                            </DialogHeader>

                            <div>
                                <label
                                    class="text-sm font-medium"
                                    for="leave_user"
                                >
                                    Employee
                                </label>
                                <Select v-model="leaveForm.user_id">
                                    <SelectTrigger
                                        id="leave_user"
                                        class="mt-2 w-full"
                                    >
                                        <SelectValue
                                            placeholder="Select employee"
                                        />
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
                                <label
                                    class="text-sm font-medium"
                                    for="leave_type"
                                >
                                    Type of Leave
                                </label>
                                <Select v-model="leaveForm.leave_type">
                                    <SelectTrigger
                                        id="leave_type"
                                        class="mt-2 w-full"
                                    >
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
                                    <label
                                        class="text-sm font-medium"
                                        for="leave_end"
                                    >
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
                                <label
                                    class="text-sm font-medium"
                                    for="leave_portion"
                                >
                                    Duration
                                </label>
                                <Select
                                    v-model="leaveForm.day_portion"
                                    :disabled="!leaveIsSingleDay"
                                >
                                    <SelectTrigger
                                        id="leave_portion"
                                        class="mt-2 w-full"
                                    >
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem
                                            v-for="portion in dayPortions"
                                            :key="portion.value"
                                            :value="portion.value"
                                        >
                                            {{ portion.label }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                                <p
                                    v-if="!leaveIsSingleDay"
                                    class="mt-2 text-xs text-muted-foreground"
                                >
                                    Half days cover a single date — set the same
                                    From and To date to file one.
                                </p>
                                <InputError
                                    class="mt-2"
                                    :message="leaveForm.errors.day_portion"
                                />
                            </div>

                            <div>
                                <label
                                    class="text-sm font-medium"
                                    for="leave_reason"
                                >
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
                                <label
                                    class="text-sm font-medium"
                                    for="leave_covered"
                                >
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
                                <Button
                                    type="submit"
                                    :disabled="leaveForm.processing"
                                >
                                    {{
                                        leaveForm.processing
                                            ? 'Filing...'
                                            : 'Submit'
                                    }}
                                </Button>
                            </DialogFooter>
                        </form>
                    </DialogContent>
                </Dialog>
            </TabsContent>

            <TabsContent
                v-for="section in analyticsSections"
                :key="section"
                :value="section"
            >
                <HrAnalyticsPanel
                    :analytics="analytics"
                    :department-options="departmentOptions"
                    :section="section"
                />
            </TabsContent>
        </Tabs>
    </div>
</template>
