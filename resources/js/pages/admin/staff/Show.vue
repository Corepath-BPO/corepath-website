<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, CalendarClock, IdCard, Wallet } from 'lucide-vue-next';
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
import { dashboard } from '@/routes';
import * as adminStaff from '@/routes/admin/staff';

const props = defineProps<{
    staff: {
        id: number;
        name: string;
        email: string;
        photo: string | null;
        employee_number: string | null;
        department_name: string | null;
        position_title: string | null;
        phone: string | null;
        hire_date: string | null;
        employment_status: string;
        leave_balance: number;
        onboarded: boolean;
        birthdate: string | null;
        gender: string | null;
        civil_status: string | null;
        address: string | null;
        emergency_contact_name: string | null;
        emergency_contact_phone: string | null;
        emergency_contact_relationship: string | null;
        sss_number: string | null;
        philhealth_number: string | null;
        pagibig_number: string | null;
        tin: string | null;
    };
    recentAttendance: {
        work_date: string;
        clock_in_at: string | null;
        clock_out_at: string | null;
        worked_minutes: number | null;
    }[];
    leaveRequests: {
        id: number;
        leave_type_label: string;
        start_date: string;
        end_date: string;
        days: number;
        status: string;
        status_label: string;
    }[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Staff', href: adminStaff.index() },
        ],
    },
});

// --- Attendance PDF date-range modal ---
const pad = (n: number) => String(n).padStart(2, '0');
const now = new Date();
const monthStart = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-01`;
const todayIso = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;

const attendanceDialogOpen = ref(false);
const reportFrom = ref(monthStart);
const reportTo = ref(todayIso);

const attendancePdfUrl = computed(
    () =>
        adminStaff.attendancePdf(props.staff.id, {
            query: { from: reportFrom.value, to: reportTo.value },
        }).url,
);

// --- Leave credits set/edit dialog ---
const creditsDialogOpen = ref(false);
const creditsForm = useForm({ leave_balance: props.staff.leave_balance });

const openCreditsDialog = () => {
    creditsForm.leave_balance = props.staff.leave_balance;
    creditsForm.clearErrors();
    creditsDialogOpen.value = true;
};

const submitCredits = () => {
    creditsForm.post(adminStaff.leaveCredits(props.staff.id).url, {
        preserveScroll: true,
        onSuccess: () => {
            creditsDialogOpen.value = false;
        },
    });
};

const initials = props.staff.name
    .split(' ')
    .map((p) => p[0])
    .filter(Boolean)
    .slice(0, 2)
    .join('')
    .toUpperCase();

const personal = [
    { label: 'Employee ID', value: props.staff.employee_number },
    { label: 'Phone', value: props.staff.phone },
    { label: 'Birthdate', value: props.staff.birthdate },
    { label: 'Gender', value: props.staff.gender },
    { label: 'Civil Status', value: props.staff.civil_status },
    { label: 'Hire Date', value: props.staff.hire_date },
    { label: 'Address', value: props.staff.address },
];

const emergency = [
    { label: 'Contact Name', value: props.staff.emergency_contact_name },
    { label: 'Contact Phone', value: props.staff.emergency_contact_phone },
    {
        label: 'Relationship',
        value: props.staff.emergency_contact_relationship,
    },
];

const government = [
    { label: 'SSS Number', value: props.staff.sss_number },
    { label: 'PhilHealth Number', value: props.staff.philhealth_number },
    { label: 'Pag-IBIG Number', value: props.staff.pagibig_number },
    { label: 'TIN', value: props.staff.tin },
];

const formatDate = (iso: string) => {
    const d = new Date(iso + 'T00:00:00');

    return d.toLocaleDateString('en-US', {
        weekday: 'short',
        month: 'short',
        day: 'numeric',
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

const statusTone = (status: string) => {
    if (status === 'approved') {
        return 'bg-emerald-500/10 text-emerald-600';
    }

    if (status === 'rejected') {
        return 'bg-destructive/10 text-destructive';
    }

    return 'bg-amber-500/10 text-amber-600';
};

const employmentTone = (status: string) => {
    if (status === 'active') {
        return 'bg-emerald-500/10 text-emerald-600';
    }

    if (status === 'terminated') {
        return 'bg-destructive/10 text-destructive';
    }

    return 'bg-amber-500/10 text-amber-600';
};
</script>

<template>
    <Head :title="staff.name" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <Link
                :href="adminStaff.index().url"
                class="inline-flex w-fit items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
            >
                <ArrowLeft class="h-4 w-4" />
                Back to staff
            </Link>

            <div class="flex flex-wrap gap-2">
                <a
                    :href="adminStaff.pdf(staff.id).url"
                    target="_blank"
                    rel="noopener"
                    class="inline-flex items-center gap-1.5 rounded-md border border-input bg-transparent px-3 py-1.5 text-sm font-medium shadow-xs transition hover:bg-accent"
                >
                    <IdCard class="h-4 w-4" />
                    Profile PDF
                </a>
                <button
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-md border border-input bg-transparent px-3 py-1.5 text-sm font-medium shadow-xs transition hover:bg-accent"
                    @click="attendanceDialogOpen = true"
                >
                    <CalendarClock class="h-4 w-4" />
                    Attendance PDF
                </button>
            </div>
        </div>

        <Dialog v-model:open="attendanceDialogOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Attendance Report</DialogTitle>
                    <DialogDescription>
                        Choose a date range for {{ staff.name }}'s attendance
                        report.
                    </DialogDescription>
                </DialogHeader>

                <div class="grid grid-cols-2 gap-4">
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
                        @click="attendanceDialogOpen = false"
                    >
                        Cancel
                    </Button>
                    <Button as-child @click="attendanceDialogOpen = false">
                        <a
                            :href="attendancePdfUrl"
                            target="_blank"
                            rel="noopener"
                        >
                            <CalendarClock class="h-4 w-4" />
                            Download
                        </a>
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <Dialog v-model:open="creditsDialogOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Set Leave Credits</DialogTitle>
                    <DialogDescription>
                        Set {{ staff.name }}'s available leave balance. Approved
                        paid leaves deduct from this automatically.
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submitCredits">
                    <div>
                        <label class="text-sm font-medium" for="leave_balance">
                            Leave credits (days)
                        </label>
                        <Input
                            id="leave_balance"
                            v-model="creditsForm.leave_balance"
                            type="number"
                            step="0.1"
                            min="0"
                            max="999"
                            class="mt-2"
                        />
                        <InputError
                            class="mt-2"
                            :message="creditsForm.errors.leave_balance"
                        />
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="creditsDialogOpen = false"
                        >
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="creditsForm.processing">
                            Save Credits
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- HEADER -->
        <div
            class="flex flex-col items-start gap-4 rounded-xl border border-sidebar-border/70 bg-card p-6 sm:flex-row sm:items-center dark:border-sidebar-border"
        >
            <div
                class="grid h-20 w-20 shrink-0 place-items-center overflow-hidden rounded-full bg-primary/10 text-xl font-bold text-primary"
            >
                <img
                    v-if="staff.photo"
                    :src="staff.photo"
                    :alt="staff.name"
                    class="h-full w-full object-cover"
                />
                <template v-else>{{ initials }}</template>
            </div>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-2xl font-bold tracking-tight">
                        {{ staff.name }}
                    </h1>
                    <span
                        :class="[
                            'rounded-full px-2.5 py-1 text-xs font-medium capitalize',
                            employmentTone(staff.employment_status),
                        ]"
                    >
                        {{ staff.employment_status }}
                    </span>
                    <span
                        v-if="!staff.onboarded"
                        class="rounded-full bg-sky-500/10 px-2.5 py-1 text-xs font-medium text-sky-600"
                    >
                        Onboarding pending
                    </span>
                </div>
                <p class="mt-1 text-sm text-muted-foreground">
                    {{ staff.position_title ?? 'No position' }}
                    <template v-if="staff.department_name">
                        · {{ staff.department_name }}</template
                    >
                </p>
                <p class="mt-0.5 text-sm text-muted-foreground">
                    {{ staff.email }}
                </p>
            </div>
        </div>

        <!-- LEAVE CREDITS -->
        <div
            class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
        >
            <div class="flex items-center gap-3">
                <div
                    class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-primary/10 text-primary"
                >
                    <Wallet class="h-5 w-5" />
                </div>
                <div>
                    <p class="text-sm font-medium">Leave Credits</p>
                    <p class="text-2xl font-bold tracking-tight">
                        {{ staff.leave_balance
                        }}<span
                            class="ml-1 text-sm font-normal text-muted-foreground"
                            >days available</span
                        >
                    </p>
                </div>
            </div>
            <Button type="button" variant="secondary" @click="openCreditsDialog">
                Set Credits
            </Button>
        </div>

        <div class="grid gap-4 lg:grid-cols-2">
            <!-- PERSONAL -->
            <section
                class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
            >
                <h2
                    class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                >
                    Personal Details
                </h2>
                <dl class="mt-4 grid gap-3 sm:grid-cols-2">
                    <div v-for="item in personal" :key="item.label">
                        <dt class="text-xs text-muted-foreground">
                            {{ item.label }}
                        </dt>
                        <dd class="mt-0.5 text-sm font-medium">
                            {{ item.value ?? '—' }}
                        </dd>
                    </div>
                </dl>
            </section>

            <!-- EMERGENCY -->
            <section
                class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
            >
                <h2
                    class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                >
                    Emergency Contact
                </h2>
                <dl class="mt-4 grid gap-3 sm:grid-cols-2">
                    <div v-for="item in emergency" :key="item.label">
                        <dt class="text-xs text-muted-foreground">
                            {{ item.label }}
                        </dt>
                        <dd class="mt-0.5 text-sm font-medium">
                            {{ item.value ?? '—' }}
                        </dd>
                    </div>
                </dl>

                <h2
                    class="mt-6 text-xs font-bold tracking-wider text-muted-foreground uppercase"
                >
                    Government IDs
                </h2>
                <dl class="mt-4 grid gap-3 sm:grid-cols-2">
                    <div v-for="item in government" :key="item.label">
                        <dt class="text-xs text-muted-foreground">
                            {{ item.label }}
                        </dt>
                        <dd class="mt-0.5 text-sm font-medium">
                            {{ item.value ?? '—' }}
                        </dd>
                    </div>
                </dl>
            </section>
        </div>

        <div class="grid gap-4 lg:grid-cols-2">
            <!-- ATTENDANCE -->
            <section
                class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
            >
                <h2
                    class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                >
                    Recent Attendance
                </h2>
                <div
                    v-if="recentAttendance.length === 0"
                    class="mt-4 py-6 text-center text-sm text-muted-foreground"
                >
                    No attendance records.
                </div>
                <table v-else class="mt-4 w-full text-sm">
                    <thead>
                        <tr class="text-xs text-muted-foreground">
                            <th class="pb-2 text-left font-medium">Date</th>
                            <th class="pb-2 text-left font-medium">In</th>
                            <th class="pb-2 text-left font-medium">Out</th>
                            <th class="pb-2 text-right font-medium">Hours</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-sidebar-border/60">
                        <tr v-for="e in recentAttendance" :key="e.work_date">
                            <td class="py-2">{{ formatDate(e.work_date) }}</td>
                            <td class="py-2">{{ e.clock_in_at ?? '—' }}</td>
                            <td class="py-2">{{ e.clock_out_at ?? '—' }}</td>
                            <td
                                class="py-2 text-right font-medium tabular-nums"
                            >
                                {{ formatHours(e.worked_minutes) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </section>

            <!-- LEAVE HISTORY -->
            <section
                class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
            >
                <h2
                    class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                >
                    Leave History
                </h2>
                <div
                    v-if="leaveRequests.length === 0"
                    class="mt-4 py-6 text-center text-sm text-muted-foreground"
                >
                    No leave applications.
                </div>
                <ul v-else class="mt-4 divide-y divide-sidebar-border/60">
                    <li
                        v-for="leave in leaveRequests"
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
                                statusTone(leave.status),
                            ]"
                        >
                            {{ leave.status_label }}
                        </span>
                    </li>
                </ul>
            </section>
        </div>
    </div>
</template>
