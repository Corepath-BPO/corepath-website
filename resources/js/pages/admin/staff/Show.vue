<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    CalendarClock,
    Camera,
    Pencil,
    PenLine,
    UserMinus,
    Wallet,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import {
    pdf as profilePdf,
    pds201Pdf,
} from '@/actions/App/Http/Controllers/Admin/StaffController';
import AttendanceEditDialog from '@/components/attendance/AttendanceEditDialog.vue';
import type { EditableTimeEntry } from '@/components/attendance/AttendanceEditDialog.vue';
import OvertimeMark from '@/components/attendance/OvertimeMark.vue';
import ScheduleVariance from '@/components/attendance/ScheduleVariance.vue';
import type { Schedule } from '@/components/attendance/ScheduleVariance.vue';
import Employee201Form from '@/components/employee-201/Employee201Form.vue';
import FileHistory from '@/components/employee-201/FileHistory.vue';
import EmployeeProfile from '@/components/employee-profile/EmployeeProfile.vue';
import EvaluationHistory from '@/components/evaluations/EvaluationHistory.vue';
import type { EvaluationRow } from '@/components/evaluations/EvaluationHistory.vue';
import JobDescriptionEditor from '@/components/JobDescriptionEditor.vue';
import JobDescriptionFileCard from '@/components/JobDescriptionFileCard.vue';
import type { JobDescriptionFile } from '@/components/JobDescriptionFileCard.vue';
import type { KpiRow } from '@/components/kpis/KpiList.vue';
import KpiReviewHistory from '@/components/kpis/KpiReviewHistory.vue';
import type { KpiReviewRow } from '@/components/kpis/KpiReviewHistory.vue';
import AdjustCreditsDialog from '@/components/leaves/AdjustCreditsDialog.vue';
import LeaveCreditHistory from '@/components/leaves/LeaveCreditHistory.vue';
import DisciplinaryRecords from '@/components/staff/DisciplinaryRecords.vue';
import type { DisciplinaryRecordRow } from '@/components/staff/DisciplinaryRecords.vue';
import SalaryHistory from '@/components/staff/SalaryHistory.vue';
import ShiftHistory from '@/components/staff/ShiftHistory.vue';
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
import { Label } from '@/components/ui/label';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { useConfirm } from '@/composables/useConfirm';
import {
    employmentStatusLabel,
    employmentStatusTone,
} from '@/lib/employment-status';
import { formatCredits, formatDays } from '@/lib/leave-credits';
import { dashboard } from '@/routes';
// KPIs are defined against the position, so the "manage" link leaves the staff
// record for the role.
import * as adminJobDescriptions from '@/routes/admin/job-descriptions';
import * as adminKpiReviews from '@/routes/admin/kpi-reviews';
import * as adminPerformanceEvaluations from '@/routes/admin/performance-evaluations';
import * as positionKpis from '@/routes/admin/positions/kpis';
import * as adminStaff from '@/routes/admin/staff';
import * as adminStaffDisciplinaryRecords from '@/routes/admin/staff/disciplinary-records';
import * as adminStaffEmployment from '@/routes/admin/staff/employment';
// Imported directly: the staff index re-exports nested groups through
// Object.assign, which drops their types.
import * as staffPhoto from '@/routes/admin/staff/photo';
import * as adminStaffSalaries from '@/routes/admin/staff/salaries';
import * as adminStaffShifts from '@/routes/admin/staff/shifts';
import type { EmployeeProfileData } from '@/types/employee-profile';
import type { LeaveCredit, LeavePolicy } from '@/types/leave-credits';
import type { ShiftOvertime } from '@/types/overtime';
// photo has no leaf route of its own, so Wayfinder emits it as a submodule
// rather than a named export on the staff index.

const { confirm } = useConfirm();

/**
 * Takes someone off the staff list and leaves their login alone -- the fix for
 * a person who was added as staff when they only ever needed an account.
 *
 * Deliberately worded as what survives, not just what goes: the whole reason
 * to reach for this rather than Remove is that the account must stay.
 */
const removeFromStaff = async () => {
    const ok = await confirm({
        title: 'Remove from staff list?',
        message: `This deletes ${props.staff.name}'s employee record and 201 File, along with their attendance, leave and evaluation history. Their account and login stay, and so does their admin access.`,
        confirmLabel: 'Remove from staff list',
    });

    if (!ok) {
        return;
    }

    router.delete(adminStaffEmployment.destroy.url(props.staff.id));
};

const photoDialogOpen = ref(false);
const photoPreview = ref<string | null>(null);

const photoForm = useForm<{ photo: File | null }>({ photo: null });

const onPhotoSelected = (event: Event) => {
    const file = (event.target as HTMLInputElement).files?.[0] ?? null;
    photoForm.photo = file;
    // Shows the chosen image before it is uploaded, so a wrong file is
    // obvious without a round trip.
    photoPreview.value = file ? URL.createObjectURL(file) : null;
};

const closePhotoDialog = () => {
    photoDialogOpen.value = false;
    photoForm.reset();
    photoForm.clearErrors();
    photoPreview.value = null;
};

const savePhoto = () => {
    photoForm.post(staffPhoto.update.url(props.staff.id), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: closePhotoDialog,
    });
};

const removePhoto = async () => {
    const ok = await confirm({
        title: 'Remove photo?',
        message:
            'The Information Sheet will print the initial placeholder instead.',
        confirmLabel: 'Remove',
    });

    if (!ok) {
        return;
    }

    router.delete(staffPhoto.destroy.url(props.staff.id), {
        preserveScroll: true,
        onSuccess: closePhotoDialog,
    });
};

type File201 = {
    canEdit: boolean;
    submission: {
        submittedAt: string | null;
        isSubmitted: boolean;
        declaredVersion: string | null;
        declaredAt: string | null;
    };
    history: Array<{
        id: number;
        section: string;
        action: string;
        subject: string | null;
        changes: Record<string, any> | null;
        by: string | null;
        at: string | null;
    }>;
    pds: Record<string, any>;
    educations: any[];
    workExperiences: any[];
    trainings: any[];
    eligibilities: any[];
    voluntaryWorks: any[];
    children: any[];
    references: any[];
    skills: any[];
    documents: any[];
    checklist: any[];
    options: {
        educationLevels: any[];
        appointmentStatuses: any[];
        ldTypes: any[];
        documentTypes: any[];
    };
    endpoints: {
        pds: string;
        educations: string;
        workExperiences: string;
        trainings: string;
        eligibilities: string;
        voluntaryWorks: string;
        children: string;
        references: string;
        skills: string;
        documents: string;
    };
};

const props = defineProps<{
    shiftAssignments: {
        id: number;
        effective_from: string;
        shift_name: string | null;
        shift_window: string | null;
        break_minutes: number | null;
        is_active: boolean;
    }[];
    shiftOptions: { value: string; label: string }[];
    salaries: {
        id: number;
        effective_date: string;
        amount: number;
        change_type: string;
        change_type_label: string;
        note: string | null;
        recorded_by: string | null;
    }[];
    salaryOptions: { value: string; label: string }[];
    staff: {
        id: number;
        name: string;
        email: string;
        photo: string | null;
        employee_number: string | null;
        department_name: string | null;
        position_title: string | null;
        position_id: number | null;
        phone: string | null;
        hire_date: string | null;
        employment_status: string;
        leave_balance: number;
        onboarded: boolean;
        job_description: { title: string; body: string }[];
        position_has_job_description: boolean;
        job_description_files: JobDescriptionFile[];
        job_description_addenda: JobDescriptionFile[];
        /** Shared by everyone who holds the position. */
        position_job_description_files: JobDescriptionFile[];
    };
    /** Null for an admin without HR access: they are not sent these at all. */
    discipline: DisciplinaryRecordRow[] | null;
    /** Same rule as discipline — withheld, not merely hidden. */
    kpiReviews: KpiReviewRow[] | null;
    /** Semi-annual appraisals. Same rule again. */
    evaluations: EvaluationRow[] | null;
    disciplineOptions: {
        offenses: { value: string; label: string }[];
        actions: { value: string; label: string }[];
        suspension_lengths: { value: string; label: string }[];
        evidence_sources: { value: string; label: string }[];
        probable_violations: { value: string; label: string }[];
        violation_types: { value: string; label: string }[];
        probable_penalties: { value: string; label: string }[];
        next_control_number: string;
        cc_emails: string[];
        expectations: Record<string, string>;
        outcomes: { value: string; label: string }[];
    };
    leaveCredits: LeaveCredit[];
    leaveCreditTypes: { value: string; label: string }[];
    leavePolicy: LeavePolicy & {
        accrued_ytd: number;
        pending_accrual: number;
        next_accrual_on: string;
    };
    recentAttendance: (EditableTimeEntry & {
        /** Set only when the shift ran past midnight. */
        end_date: string | null;
        clock_in_at: string | null;
        meal_break: string | null;
        /** "10:00 AM – 10:15 AM", or null when the break was not taken. */
        morning_break: string | null;
        afternoon_break: string | null;
        clock_out_at: string | null;
        worked_minutes: number | null;
        /** Null on a day with no shift assigned -- not a day worked perfectly. */
        schedule: Schedule | null;
        /** Set when the punches fall inside overtime the employee filed. */
        overtime: ShiftOvertime | null;
    })[];
    /** Every entry in the range below, not just the window sent above. */
    attendanceTotal: number;
    /** Y-m-d, or '' for an open end. */
    attendanceRange: { from: string; to: string };
    leaveRequests: {
        id: number;
        leave_type_label: string;
        start_date: string;
        end_date: string;
        days: number;
        status: string;
        status_label: string;
    }[];
    leaveRequestsTotal: number;
    leaveMonetizations: {
        id: number;
        days: number;
        reason: string | null;
        status: string;
        status_label: string;
        requested_on: string;
        reviewed_at: string | null;
        reviewed_by: string | null;
        review_note: string | null;
        leave_balance_after: number | null;
    }[];
    /** Read from the employee's position; empty when they hold none. */
    kpis: KpiRow[];
    awards: {
        id: number;
        title: string;
        period: string;
        citation: string | null;
        status_label: string;
        is_published: boolean;
    }[];
    assetRequests: {
        id: number;
        summary: string;
        note: string | null;
        status: string;
        status_label: string;
        submitted_at: string;
        reviewed_at: string | null;
        reviewed_by: string | null;
        decision_reason: string | null;
    }[];
    accounts: {
        id: number;
        system: string;
        label: string | null;
        username_or_email: string | null;
        date_granted: string | null;
        date_revoked: string | null;
    }[];
    assets: {
        id: number;
        asset_name: string | null;
        serial_number: string | null;
        condition: string | null;
        issued_date: string;
        returned_at: string | null;
    }[];
    file201: File201;
    profile: EmployeeProfileData;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Employees', href: adminStaff.index() },
        ],
    },
});

const tabs = computed(() => [
    { key: 'profile', label: 'Profile' },
    { key: '201', label: 'Information Sheet' },
    { key: 'employment', label: 'Employment' },
    // Accounts and equipment are one question -- what has this person been
    // issued -- and two tabs made you check both to answer it.
    { key: 'resources', label: 'Accounts & Assets' },
    { key: 'attendance', label: 'Attendance' },
    { key: 'leaves', label: 'Leave History' },
    // Only for HR. An admin without HR access is not shown the tab, and is not
    // sent the records either -- see StaffController::show().
    ...(props.kpiReviews === null
        ? []
        : [{ key: 'kpi-reviews', label: 'KPI Reviews' }]),
    ...(props.evaluations === null
        ? []
        : [{ key: 'evaluations', label: 'Performance' }]),
    ...(props.discipline === null
        ? []
        : [{ key: 'discipline', label: 'Discipline' }]),
]);

const activeTab = ref<string>('profile');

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

// --- Growing the attendance and leave windows in place ---
// Both lists open short and fetch a longer window through a partial reload,
// so a long-tenured employee's thousands of punches never arrive at once and
// the rest of the page (201 file, credits, discipline) is not re-sent either.
const HISTORY_STEP = 20;

const loadingMore = ref<'attendance' | 'leaves' | null>(null);

const showMore = (
    key: 'attendance' | 'leaves',
    prop: 'recentAttendance' | 'leaveRequests',
    shown: number,
) => {
    loadingMore.value = key;

    router.reload({
        only: [prop],
        // Both windows travel on every request. `data` replaces the query
        // string rather than merging into it, so sending only the list being
        // grown would drop the other one's widened window from the URL and
        // reset it on the next refresh.
        data: {
            ...attendanceRangeQuery(),
            attendance: props.recentAttendance.length,
            leaves: props.leaveRequests.length,
            [key]: shown + HISTORY_STEP,
        },
        onFinish: () => {
            loadingMore.value = null;
        },
    });
};

// --- Attendance date range and editing ---
const attendanceFrom = ref(props.attendanceRange.from);
const attendanceTo = ref(props.attendanceRange.to);

/** The range as query params; an open end is left off rather than sent blank. */
const attendanceRangeQuery = () => ({
    attendance_from: attendanceFrom.value || undefined,
    attendance_to: attendanceTo.value || undefined,
});

/** Narrowing starts the list over from its first window. */
const applyAttendanceRange = () => {
    loadingMore.value = 'attendance';

    router.reload({
        only: ['recentAttendance', 'attendanceTotal', 'attendanceRange'],
        data: {
            ...attendanceRangeQuery(),
            leaves: props.leaveRequests.length,
        },
        onFinish: () => {
            loadingMore.value = null;
        },
    });
};

const clearAttendanceRange = () => {
    attendanceFrom.value = '';
    attendanceTo.value = '';
    applyAttendanceRange();
};

const editingAttendance = ref<EditableTimeEntry | null>(null);

// --- Leave credits adjustment dialog ---
// Null closes it; the dialog posts to the shared leave-credit ledger so an
// adjustment made here reads identically to one made on the HR credits page.
const adjustingCredits = ref<{
    id: number;
    name: string;
    leave_balance: number;
} | null>(null);

const openCreditsDialog = () => {
    adjustingCredits.value = {
        id: props.staff.id,
        name: props.staff.name,
        leave_balance: props.staff.leave_balance,
    };
};

const initials = props.staff.name
    .split(' ')
    .map((p) => p[0])
    .filter(Boolean)
    .slice(0, 2)
    .join('')
    .toUpperCase();

const employment = [
    { label: 'Employee ID', value: props.staff.employee_number },
    { label: 'Position', value: props.staff.position_title },
    { label: 'Department', value: props.staff.department_name },
    { label: 'Hire Date', value: props.staff.hire_date },
    { label: 'Phone', value: props.staff.phone },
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

// Asset requests carry two states leave requests do not: fulfilled, which is
// the happy ending, and cancelled, which is neither a refusal nor pending.
const requestTone = (status: string) => {
    if (status === 'approved' || status === 'fulfilled') {
        return 'bg-emerald-500/10 text-emerald-600';
    }

    if (status === 'rejected') {
        return 'bg-destructive/10 text-destructive';
    }

    if (status === 'cancelled') {
        return 'bg-muted text-muted-foreground';
    }

    return 'bg-amber-500/10 text-amber-600';
};
</script>

<template>
    <Head :title="staff.name" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <Link
            :href="adminStaff.index().url"
            class="inline-flex w-fit items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
        >
            <ArrowLeft class="h-4 w-4" />
            Back to staff
        </Link>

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
                        <Input
                            id="report_from"
                            v-model="reportFrom"
                            type="date"
                            class="mt-2"
                        />
                    </div>
                    <div>
                        <label class="text-sm font-medium" for="report_to">
                            To
                        </label>
                        <Input
                            id="report_to"
                            v-model="reportTo"
                            type="date"
                            class="mt-2"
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

        <AdjustCreditsDialog
            :employee="adjustingCredits"
            :types="leaveCreditTypes"
            @close="adjustingCredits = null"
        />

        <!-- HEADER -->
        <Card
            class="flex-col items-start gap-4 p-6 sm:flex-row sm:items-center"
        >
            <button
                type="button"
                class="group relative grid h-20 w-20 shrink-0 place-items-center overflow-hidden rounded-full bg-primary/10 text-xl font-bold text-primary"
                title="Change photo"
                @click="photoDialogOpen = true"
            >
                <img
                    v-if="staff.photo"
                    :src="staff.photo"
                    :alt="staff.name"
                    class="h-full w-full object-cover"
                />
                <template v-else>{{ initials }}</template>

                <span
                    class="absolute inset-0 grid place-items-center bg-black/50 opacity-0 transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100"
                >
                    <Camera class="h-5 w-5 text-white" />
                </span>
            </button>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-2xl font-bold tracking-tight">
                        {{ staff.name }}
                    </h1>
                    <Badge
                        variant="secondary"
                        :class="employmentStatusTone(staff.employment_status)"
                    >
                        {{ employmentStatusLabel(staff.employment_status) }}
                    </Badge>
                    <Badge
                        v-if="!staff.onboarded"
                        variant="secondary"
                        class="bg-sky-500/10 text-sky-600"
                    >
                        Onboarding pending
                    </Badge>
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
        </Card>

        <!-- TABS -->
        <Tabs v-model="activeTab" class="w-full">
            <TabsList
                class="mb-6 w-fit max-w-full justify-start overflow-x-auto"
            >
                <TabsTrigger
                    v-for="tab in tabs"
                    :key="tab.key"
                    :value="tab.key"
                    class="cursor-pointer"
                >
                    {{ tab.label }}
                </TabsTrigger>
            </TabsList>

            <!-- PROFILE -->
            <TabsContent value="profile">
                <EmployeeProfile
                    :profile="profile"
                    :pdf-url="profilePdf.url(staff.id)"
                />
            </TabsContent>

            <!-- EMPLOYMENT -->
            <TabsContent value="employment">
                <JobDescriptionEditor
                    :model-value="staff.job_description"
                    :can-edit="false"
                    :endpoint="adminStaff.jobDescription(staff.id).url"
                    :kpis="kpis"
                    :kpis-manage-url="
                        staff.position_id
                            ? positionKpis.index(staff.position_id).url
                            : ''
                    "
                    :leading-sections="[
                        {
                            id: 'job-description-file',
                            title: 'Uploaded Documents',
                        },
                        {
                            id: 'employment-details',
                            title: 'Employment Details',
                        },
                        { id: 'salary-history', title: 'Salary History' },
                        { id: 'recognition', title: 'Recognition' },
                    ]"
                >
                    <!--
                        Sections of the document, carrying the same card and
                        scroll-margin as the job-description ones so the
                        navigator lands on them identically.
                    -->
                    <template #leading>
                        <!--
                            Writing happens on the job descriptions screen,
                            where HR works through them one at a time. This
                            section shows the document and points at the
                            editor, so it stands whether or not a file has
                            been uploaded yet.
                        -->
                        <section
                            id="job-description-file"
                            class="scroll-mt-4 rounded-xl border bg-card p-5"
                        >
                            <div
                                class="mb-3 flex flex-wrap items-center justify-between gap-3"
                            >
                                <h3 class="font-semibold">
                                    Uploaded Documents
                                </h3>
                                <Button variant="outline" size="sm" as-child>
                                    <Link
                                        :href="
                                            adminJobDescriptions.edit(staff.id)
                                        "
                                    >
                                        <PenLine class="size-4" />
                                        Edit job description
                                    </Link>
                                </Button>
                            </div>
                            <JobDescriptionFileCard
                                bare
                                :files="staff.job_description_files"
                                title=""
                                description=""
                            />
                            <template
                                v-if="staff.job_description_addenda.length"
                            >
                                <h4
                                    class="mt-5 mb-3 text-sm font-medium text-muted-foreground"
                                >
                                    Addenda
                                </h4>
                                <JobDescriptionFileCard
                                    bare
                                    :files="staff.job_description_addenda"
                                    title=""
                                    description=""
                                />
                            </template>
                            <template
                                v-if="
                                    staff.position_job_description_files.length
                                "
                            >
                                <h4
                                    class="mt-5 mb-3 text-sm font-medium text-muted-foreground"
                                >
                                    From the position template
                                </h4>
                                <JobDescriptionFileCard
                                    bare
                                    :files="
                                        staff.position_job_description_files
                                    "
                                    title=""
                                    description=""
                                />
                            </template>
                        </section>

                        <section
                            id="employment-details"
                            class="scroll-mt-4 rounded-xl border bg-card p-5"
                        >
                            <h3 class="mb-3 font-semibold">
                                Employment Details
                            </h3>
                            <dl
                                class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3"
                            >
                                <div
                                    v-for="item in employment"
                                    :key="item.label"
                                >
                                    <dt class="text-xs text-muted-foreground">
                                        {{ item.label }}
                                    </dt>
                                    <dd class="mt-0.5 text-sm font-medium">
                                        {{ item.value ?? '—' }}
                                    </dd>
                                </div>
                            </dl>

                            <!--
                                Sits under the employment facts because that is
                                what it undoes. Kept off the staff list, where
                                it would be a fourth icon beside Remove and
                                indistinguishable from it.
                            -->
                            <div class="mt-5 border-t pt-4">
                                <div
                                    class="flex flex-wrap items-center justify-between gap-3"
                                >
                                    <p class="text-xs text-muted-foreground">
                                        Added as staff by mistake? Remove the
                                        employee record and keep the account.
                                    </p>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        @click="removeFromStaff"
                                    >
                                        <UserMinus class="size-4" />
                                        Remove from staff list
                                    </Button>
                                </div>
                            </div>
                        </section>

                        <section
                            id="shift-schedule"
                            class="scroll-mt-4 rounded-xl border bg-card p-5"
                        >
                            <ShiftHistory
                                :assignments="shiftAssignments"
                                :options="shiftOptions"
                                :store-url="
                                    adminStaffShifts.store(staff.id).url
                                "
                                :destroy-url="
                                    (id) =>
                                        adminStaffShifts.destroy([staff.id, id])
                                            .url
                                "
                            />
                        </section>

                        <section
                            id="salary-history"
                            class="scroll-mt-4 rounded-xl border bg-card p-5"
                        >
                            <SalaryHistory
                                :salaries="salaries"
                                :options="salaryOptions"
                                :store-url="
                                    adminStaffSalaries.store(staff.id).url
                                "
                            />
                        </section>

                        <section
                            id="recognition"
                            class="scroll-mt-4 rounded-xl border bg-card p-5"
                        >
                            <h3 class="mb-3 font-semibold">Recognition</h3>
                            <p
                                v-if="awards.length === 0"
                                class="py-4 text-center text-sm text-muted-foreground"
                            >
                                No awards recorded.
                            </p>
                            <ul
                                v-else
                                class="divide-y divide-sidebar-border/60"
                            >
                                <li
                                    v-for="award in awards"
                                    :key="award.id"
                                    class="flex flex-wrap items-start justify-between gap-3 py-3 first:pt-0"
                                >
                                    <div class="min-w-0">
                                        <p class="text-sm font-medium">
                                            {{ award.title }}
                                        </p>
                                        <p
                                            class="text-xs text-muted-foreground"
                                        >
                                            {{ award.period }}
                                        </p>
                                        <p
                                            v-if="award.citation"
                                            class="mt-1 text-xs text-muted-foreground"
                                        >
                                            {{ award.citation }}
                                        </p>
                                    </div>
                                    <Badge
                                        variant="secondary"
                                        :class="
                                            award.is_published
                                                ? 'bg-emerald-500/10 text-emerald-600'
                                                : 'bg-muted text-muted-foreground'
                                        "
                                    >
                                        {{ award.status_label }}
                                    </Badge>
                                </li>
                            </ul>
                        </section>
                    </template>
                </JobDescriptionEditor>
            </TabsContent>

            <!-- ACCOUNTS -->
            <!-- ACCOUNTS & ASSETS -->
            <TabsContent value="resources" class="flex flex-col gap-4">
                <Card class="gap-0 p-5">
                    <h2
                        class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                    >
                        System Accounts
                    </h2>
                    <div
                        v-if="accounts.length === 0"
                        class="mt-4 py-6 text-center text-sm text-muted-foreground"
                    >
                        No accounts assigned.
                    </div>
                    <ul v-else class="mt-4 divide-y divide-sidebar-border/60">
                        <li
                            v-for="account in accounts"
                            :key="account.id"
                            class="flex flex-wrap items-center justify-between gap-3 py-3"
                        >
                            <div class="min-w-0">
                                <p class="text-sm font-medium">
                                    {{ account.system }}
                                    <span
                                        v-if="account.label"
                                        class="text-muted-foreground"
                                        >· {{ account.label }}</span
                                    >
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    {{ account.username_or_email ?? '—' }}
                                </p>
                            </div>
                            <Badge
                                variant="secondary"
                                :class="
                                    account.date_revoked
                                        ? 'bg-muted text-muted-foreground'
                                        : 'bg-emerald-500/10 text-emerald-600'
                                "
                            >
                                {{
                                    account.date_revoked ? 'Revoked' : 'Active'
                                }}
                            </Badge>
                        </li>
                    </ul>
                </Card>

                <Card class="gap-0 p-5">
                    <h2
                        class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                    >
                        Assigned Equipment
                    </h2>
                    <div
                        v-if="assets.length === 0"
                        class="mt-4 py-6 text-center text-sm text-muted-foreground"
                    >
                        No equipment assigned.
                    </div>
                    <table v-else class="mt-4 w-full text-sm">
                        <thead>
                            <tr class="text-xs text-muted-foreground">
                                <th class="pb-2 text-left font-medium">
                                    Asset
                                </th>
                                <th class="pb-2 text-left font-medium">
                                    Serial No.
                                </th>
                                <th class="pb-2 text-left font-medium">
                                    Condition
                                </th>
                                <th class="pb-2 text-left font-medium">
                                    Issued
                                </th>
                                <th class="pb-2 text-right font-medium">
                                    Status
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-sidebar-border/60">
                            <tr v-for="asset in assets" :key="asset.id">
                                <td class="py-2 font-medium">
                                    {{ asset.asset_name ?? '—' }}
                                </td>
                                <td class="py-2">
                                    {{ asset.serial_number ?? '—' }}
                                </td>
                                <td class="py-2">
                                    {{ asset.condition ?? '—' }}
                                </td>
                                <td class="py-2">{{ asset.issued_date }}</td>
                                <td class="py-2 text-right">
                                    <Badge
                                        variant="secondary"
                                        :class="
                                            asset.returned_at
                                                ? 'bg-muted text-muted-foreground'
                                                : 'bg-emerald-500/10 text-emerald-600'
                                        "
                                    >
                                        {{
                                            asset.returned_at
                                                ? `Returned ${asset.returned_at}`
                                                : 'In possession'
                                        }}
                                    </Badge>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </Card>

                <Card class="gap-0 p-5">
                    <h2
                        class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                    >
                        Equipment &amp; Access Requests
                    </h2>
                    <div
                        v-if="assetRequests.length === 0"
                        class="mt-4 py-6 text-center text-sm text-muted-foreground"
                    >
                        No requests filed.
                    </div>
                    <ul v-else class="mt-4 divide-y divide-sidebar-border/60">
                        <li
                            v-for="assetRequest in assetRequests"
                            :key="assetRequest.id"
                            class="flex flex-wrap items-start justify-between gap-3 py-3"
                        >
                            <div class="min-w-0">
                                <p class="text-sm font-medium">
                                    {{ assetRequest.summary || 'No items' }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    Filed {{ assetRequest.submitted_at }}
                                    <template v-if="assetRequest.reviewed_at">
                                        · reviewed
                                        {{ assetRequest.reviewed_at }}
                                        <template
                                            v-if="assetRequest.reviewed_by"
                                        >
                                            by {{ assetRequest.reviewed_by }}
                                        </template>
                                    </template>
                                </p>
                                <p
                                    v-if="assetRequest.note"
                                    class="mt-1 text-xs text-muted-foreground"
                                >
                                    {{ assetRequest.note }}
                                </p>
                                <p
                                    v-if="assetRequest.decision_reason"
                                    class="mt-1 text-xs text-muted-foreground italic"
                                >
                                    “{{ assetRequest.decision_reason }}”
                                </p>
                            </div>
                            <Badge
                                variant="secondary"
                                :class="requestTone(assetRequest.status)"
                            >
                                {{ assetRequest.status_label }}
                            </Badge>
                        </li>
                    </ul>
                </Card>
            </TabsContent>

            <!-- 201 FILE -->
            <TabsContent value="201">
                <Employee201Form
                    :can-edit="file201.canEdit"
                    :pds="file201.pds"
                    :educations="file201.educations"
                    :work-experiences="file201.workExperiences"
                    :trainings="file201.trainings"
                    :eligibilities="file201.eligibilities"
                    :voluntary-works="file201.voluntaryWorks"
                    :children="file201.children"
                    :references="file201.references"
                    :skills="file201.skills"
                    :documents="file201.documents"
                    :checklist="file201.checklist"
                    :options="file201.options"
                    :endpoints="file201.endpoints"
                    :pdf-url="pds201Pdf.url(staff.id)"
                />

                <!-- Mirrors the form's own grid so these match the width of
                     its cards rather than spanning the whole tab. The first
                     column is the space the section navigator occupies, so
                     this width has to track the navigator's: at 210px against
                     a 320px nav they sat a column-width to the left of the
                     sections above them. -->
                <div
                    class="mt-6 lg:grid lg:grid-cols-[320px_minmax(0,1fr)] lg:items-start lg:gap-8"
                >
                    <div class="hidden lg:block" aria-hidden="true"></div>

                    <div class="flex min-w-0 flex-col gap-4">
                        <p
                            v-if="file201.submission.isSubmitted"
                            class="text-sm text-muted-foreground"
                        >
                            Certified by the employee on
                            {{
                                new Date(
                                    file201.submission.submittedAt!,
                                ).toLocaleString()
                            }}
                            (declaration
                            {{ file201.submission.declaredVersion }}).
                        </p>
                        <p v-else class="text-sm text-muted-foreground">
                            This Information Sheet has not been certified by the
                            employee.
                        </p>

                        <FileHistory :history="file201.history" />
                    </div>
                </div>
            </TabsContent>

            <!-- ATTENDANCE -->
            <TabsContent value="attendance">
                <Card class="gap-0 p-5">
                    <div class="flex items-center justify-between gap-2">
                        <h2
                            class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                        >
                            Attendance
                        </h2>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="attendanceDialogOpen = true"
                        >
                            <CalendarClock class="h-4 w-4" />
                            Attendance PDF
                        </Button>
                    </div>
                    <div class="mt-4 flex flex-wrap items-end gap-2">
                        <div>
                            <Label
                                for="attendance_from"
                                class="text-xs text-muted-foreground"
                            >
                                From
                            </Label>
                            <Input
                                id="attendance_from"
                                v-model="attendanceFrom"
                                type="date"
                                class="mt-1 w-auto"
                                @change="applyAttendanceRange"
                            />
                        </div>
                        <div>
                            <Label
                                for="attendance_to"
                                class="text-xs text-muted-foreground"
                            >
                                To
                            </Label>
                            <Input
                                id="attendance_to"
                                v-model="attendanceTo"
                                type="date"
                                class="mt-1 w-auto"
                                @change="applyAttendanceRange"
                            />
                        </div>
                        <Button
                            v-if="attendanceFrom || attendanceTo"
                            type="button"
                            variant="ghost"
                            size="sm"
                            @click="clearAttendanceRange"
                        >
                            Clear
                        </Button>
                    </div>
                    <div
                        v-if="recentAttendance.length === 0"
                        class="mt-4 py-6 text-center text-sm text-muted-foreground"
                    >
                        {{
                            attendanceFrom || attendanceTo
                                ? 'No attendance records in this range.'
                                : 'No attendance records.'
                        }}
                    </div>
                    <div v-else class="mt-4 overflow-x-auto">
                        <table class="w-full text-sm whitespace-nowrap">
                            <thead>
                                <tr class="text-xs text-muted-foreground">
                                    <th class="pb-2 text-left font-medium">
                                        Date
                                    </th>
                                    <th class="pb-2 text-left font-medium">
                                        In
                                    </th>
                                    <th class="pb-2 text-left font-medium">
                                        Morning Break
                                    </th>
                                    <th class="pb-2 text-left font-medium">
                                        Meal Break
                                    </th>
                                    <th class="pb-2 text-left font-medium">
                                        Afternoon Break
                                    </th>
                                    <th class="pb-2 text-left font-medium">
                                        Out
                                    </th>
                                    <th class="pb-2 text-right font-medium">
                                        Hours
                                    </th>
                                    <th class="pb-2 pl-4 text-left font-medium">
                                        Against Schedule
                                    </th>
                                    <th class="pb-2 text-right font-medium">
                                        <span class="sr-only">Actions</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-sidebar-border/60">
                                <tr v-for="e in recentAttendance" :key="e.id">
                                    <td class="py-2">
                                        {{ formatDate(e.work_date) }}
                                    </td>
                                    <td class="py-2">
                                        {{ e.clock_in_at ?? '—' }}
                                    </td>
                                    <td class="py-2">
                                        {{ e.morning_break ?? '—' }}
                                    </td>
                                    <td class="py-2">
                                        {{ e.meal_break ?? '—' }}
                                    </td>
                                    <td class="py-2">
                                        {{ e.afternoon_break ?? '—' }}
                                    </td>
                                    <td class="py-2">
                                        {{ e.clock_out_at ?? '—' }}
                                        <span
                                            v-if="e.end_date"
                                            class="block text-xs text-muted-foreground"
                                        >
                                            {{ formatDate(e.end_date) }}
                                        </span>
                                    </td>
                                    <td
                                        class="py-2 text-right font-medium tabular-nums"
                                    >
                                        {{ formatHours(e.worked_minutes) }}
                                    </td>
                                    <!--
                                        The same badges as the attendance screen
                                        and the report, off the same figures: one
                                        person's lateness must not read three ways
                                        on three pages.
                                    -->
                                    <td class="py-2 pl-4">
                                        <div
                                            class="flex flex-wrap items-center gap-1.5"
                                        >
                                            <ScheduleVariance
                                                :schedule="e.schedule"
                                                compact
                                            />
                                            <OvertimeMark
                                                :overtime="e.overtime"
                                            />
                                        </div>
                                    </td>
                                    <td class="py-2 text-right">
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            :aria-label="`Edit ${formatDate(e.work_date)}`"
                                            @click="editingAttendance = e"
                                        >
                                            <Pencil class="h-4 w-4" />
                                        </Button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div
                        v-if="attendanceTotal > 0"
                        class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t pt-4"
                    >
                        <p class="text-xs text-muted-foreground">
                            Showing {{ recentAttendance.length }} of
                            {{ attendanceTotal }}
                        </p>
                        <Button
                            v-if="recentAttendance.length < attendanceTotal"
                            type="button"
                            variant="outline"
                            size="sm"
                            :disabled="loadingMore === 'attendance'"
                            @click="
                                showMore(
                                    'attendance',
                                    'recentAttendance',
                                    recentAttendance.length,
                                )
                            "
                        >
                            {{
                                loadingMore === 'attendance'
                                    ? 'Loading…'
                                    : 'Show more'
                            }}
                        </Button>
                    </div>
                </Card>
            </TabsContent>

            <AttendanceEditDialog
                :entry="editingAttendance"
                :employee-name="staff.name"
                @close="editingAttendance = null"
            />

            <!-- LEAVE HISTORY -->
            <TabsContent value="leaves" class="flex flex-col gap-4">
                <Card
                    class="flex-row flex-wrap items-center justify-between gap-4 p-5"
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
                                {{ formatCredits(staff.leave_balance)
                                }}<span
                                    class="ml-1 text-sm font-normal text-muted-foreground"
                                    >days available</span
                                >
                            </p>
                            <p class="text-xs text-muted-foreground">
                                {{ formatCredits(leavePolicy.accrued_ytd) }}
                                days accrued this year ·
                                {{ formatCredits(leavePolicy.monthly_rate) }} a
                                month, next on
                                {{ leavePolicy.next_accrual_on }}
                            </p>
                            <p
                                v-if="leavePolicy.pending_accrual > 0"
                                class="text-xs text-amber-600 dark:text-amber-500"
                            >
                                Behind the accrual schedule — the next run adds
                                {{ formatCredits(leavePolicy.pending_accrual) }}
                                days.
                            </p>
                        </div>
                    </div>
                    <Button
                        type="button"
                        variant="secondary"
                        @click="openCreditsDialog"
                    >
                        Adjust Credits
                    </Button>
                </Card>

                <Card class="gap-0 p-5">
                    <h2
                        class="mb-4 text-xs font-bold tracking-wider text-muted-foreground uppercase"
                    >
                        Credit History
                    </h2>
                    <LeaveCreditHistory
                        :credits="leaveCredits"
                        empty-label="No credit movements yet. Accruals, approved leaves, cash-outs, and manual adjustments all appear here."
                    />
                </Card>

                <Card class="gap-0 p-5">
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
                                    {{ formatDays(leave.days) }}
                                </p>
                            </div>
                            <Badge
                                variant="secondary"
                                :class="statusTone(leave.status)"
                            >
                                {{ leave.status_label }}
                            </Badge>
                        </li>
                    </ul>

                    <div
                        v-if="leaveRequestsTotal > 0"
                        class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t pt-4"
                    >
                        <p class="text-xs text-muted-foreground">
                            Showing {{ leaveRequests.length }} of
                            {{ leaveRequestsTotal }}
                        </p>
                        <Button
                            v-if="leaveRequests.length < leaveRequestsTotal"
                            type="button"
                            variant="outline"
                            size="sm"
                            :disabled="loadingMore === 'leaves'"
                            @click="
                                showMore(
                                    'leaves',
                                    'leaveRequests',
                                    leaveRequests.length,
                                )
                            "
                        >
                            {{
                                loadingMore === 'leaves'
                                    ? 'Loading…'
                                    : 'Show more'
                            }}
                        </Button>
                    </div>
                </Card>

                <Card class="gap-0 p-5">
                    <h2
                        class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                    >
                        Leave Monetization
                    </h2>
                    <div
                        v-if="leaveMonetizations.length === 0"
                        class="mt-4 py-6 text-center text-sm text-muted-foreground"
                    >
                        No cash-out requests.
                    </div>
                    <ul v-else class="mt-4 divide-y divide-sidebar-border/60">
                        <li
                            v-for="cashOut in leaveMonetizations"
                            :key="cashOut.id"
                            class="flex flex-wrap items-start justify-between gap-3 py-3"
                        >
                            <div class="min-w-0">
                                <p class="text-sm font-medium">
                                    {{ formatCredits(cashOut.days) }}
                                    {{ cashOut.days === 1 ? 'day' : 'days' }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    Requested {{ cashOut.requested_on }}
                                    <template v-if="cashOut.reviewed_at">
                                        · reviewed
                                        {{ cashOut.reviewed_at }}
                                        <template v-if="cashOut.reviewed_by">
                                            by {{ cashOut.reviewed_by }}
                                        </template>
                                    </template>
                                </p>
                                <p
                                    v-if="cashOut.reason"
                                    class="mt-1 text-xs text-muted-foreground"
                                >
                                    {{ cashOut.reason }}
                                </p>
                                <p
                                    v-if="cashOut.review_note"
                                    class="mt-1 text-xs text-muted-foreground italic"
                                >
                                    “{{ cashOut.review_note }}”
                                </p>
                            </div>
                            <Badge
                                variant="secondary"
                                :class="statusTone(cashOut.status)"
                            >
                                {{ cashOut.status_label }}
                            </Badge>
                        </li>
                    </ul>
                </Card>
            </TabsContent>

            <!-- KPI REVIEWS -->
            <TabsContent v-if="kpiReviews" value="kpi-reviews">
                <Card class="gap-0 p-5">
                    <div
                        class="mb-4 flex flex-wrap items-center justify-between gap-2"
                    >
                        <h2
                            class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                        >
                            Monthly KPI Reviews
                        </h2>
                        <Button as-child variant="outline" size="sm">
                            <Link :href="adminKpiReviews.index.url()">
                                Open the review queue
                            </Link>
                        </Button>
                    </div>
                    <KpiReviewHistory
                        :reviews="kpiReviews"
                        :review-url="(id) => adminKpiReviews.show.url(id)"
                        empty-label="No reviews opened for this employee yet."
                    />
                </Card>
            </TabsContent>

            <!-- PERFORMANCE EVALUATIONS -->
            <TabsContent v-if="evaluations" value="evaluations">
                <Card class="gap-0 p-5">
                    <div
                        class="mb-4 flex flex-wrap items-center justify-between gap-2"
                    >
                        <h2
                            class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                        >
                            Semi-Annual Evaluations
                        </h2>
                        <Button as-child variant="outline" size="sm">
                            <Link
                                :href="adminPerformanceEvaluations.index.url()"
                            >
                                Open the appraisal queue
                            </Link>
                        </Button>
                    </div>
                    <EvaluationHistory
                        :evaluations="evaluations"
                        :evaluation-url="
                            (id) => adminPerformanceEvaluations.show.url(id)
                        "
                        empty-label="No appraisals opened for this employee yet."
                    />
                </Card>
            </TabsContent>

            <!-- DISCIPLINE -->
            <TabsContent v-if="discipline" value="discipline">
                <Card class="gap-0 p-5">
                    <DisciplinaryRecords
                        :records="discipline"
                        :options="disciplineOptions"
                        :base-url="
                            adminStaffDisciplinaryRecords.store.url(staff.id)
                        "
                    />
                </Card>
            </TabsContent>
        </Tabs>
        <Dialog v-model:open="photoDialogOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Staff photo</DialogTitle>
                    <DialogDescription>
                        This is the same photo the employee sees on their own
                        profile and the one printed on their Information Sheet.
                    </DialogDescription>
                </DialogHeader>

                <div class="flex items-center gap-4">
                    <div
                        class="grid h-20 w-20 shrink-0 place-items-center overflow-hidden rounded-full bg-primary/10 text-xl font-bold text-primary"
                    >
                        <img
                            v-if="photoPreview ?? staff.photo"
                            :src="photoPreview ?? staff.photo!"
                            alt=""
                            class="h-full w-full object-cover"
                        />
                        <template v-else>{{ initials }}</template>
                    </div>

                    <div class="grid flex-1 gap-2">
                        <Label for="staff-photo">Choose an image</Label>
                        <Input
                            id="staff-photo"
                            type="file"
                            accept="image/png,image/jpeg,image/webp"
                            @change="onPhotoSelected"
                        />
                        <p
                            v-if="photoForm.errors.photo"
                            class="text-sm text-destructive"
                        >
                            {{ photoForm.errors.photo }}
                        </p>
                        <p v-else class="text-xs text-muted-foreground">
                            PNG, JPG or WebP, up to 2MB.
                        </p>
                    </div>
                </div>

                <DialogFooter class="gap-2 sm:justify-between">
                    <Button
                        v-if="staff.photo"
                        variant="ghost"
                        :disabled="photoForm.processing"
                        @click="removePhoto"
                    >
                        Remove photo
                    </Button>
                    <span v-else />

                    <div class="flex gap-2">
                        <Button
                            variant="ghost"
                            @click="photoDialogOpen = false"
                        >
                            Cancel
                        </Button>
                        <Button
                            :disabled="!photoForm.photo || photoForm.processing"
                            @click="savePhoto"
                        >
                            Save
                        </Button>
                    </div>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
