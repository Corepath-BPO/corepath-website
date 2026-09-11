<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Check, ClipboardCheck, Search, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import {
    approve,
    reject,
} from '@/actions/App/Http/Controllers/LeaveApprovalController';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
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
import { Textarea } from '@/components/ui/textarea';
import { formatCredits, formatDays } from '@/lib/leave-credits';
import { dashboard } from '@/routes';
import * as leaveApprovals from '@/routes/leave-approvals';

type LeaveRequest = {
    id: number;
    employee_name: string;
    employee_photo: string | null;
    employee_number: string | null;
    employee_leave_balance: number | null;
    leave_type_label: string;
    leave_type_other: string | null;
    start_date: string;
    end_date: string;
    day_portion: string;
    day_portion_label: string;
    days: number;
    charged_days: number | null;
    reason: string;
    work_covered_by: string | null;
    status: string;
    status_label: string;
    pay_status_label: string | null;
    review_note: string | null;
    reviewer_name: string | null;
    reviewed_at: string | null;
    filed_at: string | null;
};

const props = defineProps<{ leaveRequests: LeaveRequest[] }>();

const search = ref('');
const statusFilter = ref<'all' | 'pending' | 'approved' | 'rejected'>('all');

const pendingCount = computed(
    () =>
        props.leaveRequests.filter((leave) => leave.status === 'pending')
            .length,
);

const filteredRequests = computed(() => {
    const term = search.value.trim().toLowerCase();

    return props.leaveRequests.filter((leave) => {
        const matchesStatus =
            statusFilter.value === 'all' || leave.status === statusFilter.value;
        const matchesSearch =
            term === '' ||
            leave.employee_name.toLowerCase().includes(term) ||
            (leave.employee_number ?? '').toLowerCase().includes(term);

        return matchesStatus && matchesSearch;
    });
});

const dialogOpen = ref(false);
const mode = ref<'approve' | 'reject'>('approve');
const current = ref<LeaveRequest | null>(null);

const form = useForm({
    pay_status: 'with_pay',
    review_note: '',
});

const dialogTitle = computed(() =>
    mode.value === 'approve' ? 'Approve Leave' : 'Disapprove Leave',
);

/** What approving would leave on the balance, shown before it is committed. */
const creditPreview = computed(() => {
    const leave = current.value;

    if (!leave || leave.employee_leave_balance === null) {
        return null;
    }

    const before = Number(leave.employee_leave_balance);
    const deducts = form.pay_status === 'with_pay';

    return {
        before,
        // Not floored at zero: approving with pay against too small a balance
        // leaves the employee owing, and the preview has to say so rather than
        // promise a zero the ledger will not write.
        after: deducts ? Math.round((before - leave.days) * 100) / 100 : before,
        deducts,
    };
});

const openApprove = (leave: LeaveRequest) => {
    current.value = leave;
    mode.value = 'approve';
    form.reset();
    form.pay_status = 'with_pay';
    dialogOpen.value = true;
};

const openReject = (leave: LeaveRequest) => {
    current.value = leave;
    mode.value = 'reject';
    form.reset();
    dialogOpen.value = true;
};

const closeDialog = () => {
    dialogOpen.value = false;
    current.value = null;
    form.reset();
};

const submit = () => {
    if (!current.value) {
        return;
    }

    const action = mode.value === 'approve' ? approve : reject;

    form.post(action.url(current.value.id), {
        preserveScroll: true,
        onSuccess: () => closeDialog(),
    });
};

const formatDate = (iso: string) =>
    new Date(iso + 'T00:00:00').toLocaleDateString('en-US', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    });

const statusTone = (status: string) => {
    if (status === 'approved') {
        return 'bg-emerald-500/10 text-emerald-600';
    }

    if (status === 'rejected') {
        return 'bg-destructive/10 text-destructive';
    }

    return 'bg-amber-500/10 text-amber-600';
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Leave Approvals', href: leaveApprovals.index() },
        ],
    },
});
</script>

<template>
    <Head title="Leave Approvals" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Leave Approvals"
            :description="
                pendingCount === 1
                    ? '1 application from your team is waiting on you.'
                    : `${pendingCount} applications from your team are waiting on you.`
            "
        />

        <div
            class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-end"
        >
            <div class="relative">
                <Search
                    class="pointer-events-none absolute top-1/2 left-2.5 h-4 w-4 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    v-model="search"
                    type="search"
                    placeholder="Search your team…"
                    class="w-full pl-8 sm:w-56"
                />
            </div>
            <Select v-model="statusFilter">
                <SelectTrigger class="w-full sm:w-48">
                    <SelectValue placeholder="All statuses" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All statuses</SelectItem>
                    <SelectItem value="pending">Pending</SelectItem>
                    <SelectItem value="approved">Approved</SelectItem>
                    <SelectItem value="rejected">Disapproved</SelectItem>
                </SelectContent>
            </Select>
        </div>

        <div
            v-if="leaveRequests.length === 0"
            class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-sidebar-border/70 bg-card py-20 text-center dark:border-sidebar-border"
        >
            <div
                class="grid h-12 w-12 place-items-center rounded-full bg-primary/10 text-primary"
            >
                <ClipboardCheck class="h-5 w-5" />
            </div>
            <p class="text-sm font-medium">
                Nobody on your team has filed leave yet
            </p>
        </div>

        <div
            v-else-if="filteredRequests.length === 0"
            class="rounded-xl border border-dashed border-sidebar-border/70 bg-card py-12 text-center text-sm text-muted-foreground dark:border-sidebar-border"
        >
            No leave requests match your search.
        </div>

        <div v-else class="grid gap-4">
            <Card
                v-for="leave in filteredRequests"
                :key="leave.id"
                class="gap-0 p-5"
            >
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex min-w-0 items-start gap-3">
                        <StaffAvatar
                            :name="leave.employee_name"
                            :photo="leave.employee_photo"
                            class="mt-0.5"
                        />
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="font-semibold">
                                    {{ leave.employee_name }}
                                </h2>
                                <span
                                    v-if="leave.employee_number"
                                    class="font-mono text-xs text-muted-foreground"
                                >
                                    {{ leave.employee_number }}
                                </span>
                                <Badge
                                    variant="secondary"
                                    :class="statusTone(leave.status)"
                                >
                                    {{ leave.status_label }}
                                </Badge>
                            </div>
                            <p class="mt-1 text-sm text-muted-foreground">
                                {{ leave.leave_type_label
                                }}<template v-if="leave.leave_type_other">
                                    — {{ leave.leave_type_other }}</template
                                >
                                · {{ formatDate(leave.start_date) }} –
                                {{ formatDate(leave.end_date) }} ·
                                <span class="font-medium text-foreground">{{
                                    formatDays(leave.days)
                                }}</span
                                ><template
                                    v-if="leave.day_portion !== 'whole_day'"
                                >
                                    · {{ leave.day_portion_label }}</template
                                >
                            </p>
                        </div>
                    </div>

                    <div
                        v-if="leave.status === 'pending'"
                        class="flex flex-wrap gap-2"
                    >
                        <Button
                            type="button"
                            size="sm"
                            @click="openApprove(leave)"
                        >
                            <Check class="h-4 w-4" />
                            Approve
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            variant="destructive"
                            @click="openReject(leave)"
                        >
                            <X class="h-4 w-4" />
                            Disapprove
                        </Button>
                    </div>
                </div>

                <dl
                    class="mt-4 grid gap-3 border-t border-sidebar-border/60 pt-4 text-sm sm:grid-cols-2"
                >
                    <div>
                        <dt class="text-xs font-medium text-muted-foreground">
                            Reason
                        </dt>
                        <dd class="mt-0.5">{{ leave.reason }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-muted-foreground">
                            Work Covered By
                        </dt>
                        <dd class="mt-0.5">
                            {{ leave.work_covered_by ?? '—' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-muted-foreground">
                            Date Filed
                        </dt>
                        <dd class="mt-0.5">
                            {{
                                leave.filed_at
                                    ? formatDate(leave.filed_at)
                                    : '—'
                            }}
                        </dd>
                    </div>
                    <div v-if="leave.status !== 'pending'">
                        <dt class="text-xs font-medium text-muted-foreground">
                            Decision
                        </dt>
                        <dd class="mt-0.5">
                            {{ leave.pay_status_label ?? leave.status_label }}
                            <template v-if="leave.reviewer_name">
                                · by {{ leave.reviewer_name }}</template
                            >
                        </dd>
                    </div>
                    <div v-if="leave.review_note" class="sm:col-span-2">
                        <dt class="text-xs font-medium text-muted-foreground">
                            Remarks
                        </dt>
                        <dd class="mt-0.5">{{ leave.review_note }}</dd>
                    </div>
                </dl>
            </Card>
        </div>

        <Dialog
            :open="dialogOpen"
            @update:open="(v) => (v ? (dialogOpen = true) : closeDialog())"
        >
            <DialogContent class="sm:max-w-lg">
                <form class="space-y-5" @submit.prevent="submit">
                    <DialogHeader>
                        <DialogTitle>{{ dialogTitle }}</DialogTitle>
                        <DialogDescription v-if="current">
                            {{ current.employee_name }} ·
                            {{ current.leave_type_label }} ({{
                                formatDays(current.days)
                            }}<template
                                v-if="current.day_portion !== 'whole_day'"
                                >, {{ current.day_portion_label }}</template
                            >)
                        </DialogDescription>
                    </DialogHeader>

                    <div v-if="mode === 'approve'">
                        <label class="text-sm font-medium" for="pay_status">
                            Pay Status
                        </label>
                        <Select v-model="form.pay_status">
                            <SelectTrigger id="pay_status" class="mt-2 w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="with_pay">
                                    Approved with Pay
                                </SelectItem>
                                <SelectItem value="without_pay">
                                    Approved without Pay
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError
                            class="mt-2"
                            :message="form.errors.pay_status"
                        />

                        <div
                            v-if="creditPreview"
                            class="mt-3 rounded-md border border-sidebar-border/70 bg-muted/40 px-3 py-2 text-sm dark:border-sidebar-border"
                        >
                            <template v-if="creditPreview.deducts">
                                Paid leave deducts
                                <span class="font-semibold">{{
                                    formatDays(current?.days ?? 0)
                                }}</span>
                                — balance
                                {{ formatCredits(creditPreview.before) }} →
                                <span
                                    class="font-semibold"
                                    :class="
                                        creditPreview.after < 0
                                            ? 'text-amber-600 dark:text-amber-400'
                                            : ''
                                    "
                                    >{{
                                        formatCredits(creditPreview.after)
                                    }}</span
                                >
                            </template>
                            <template v-else>
                                Unpaid leave leaves the balance at
                                <span class="font-semibold">{{
                                    formatCredits(creditPreview.before)
                                }}</span>
                                .
                            </template>
                        </div>
                    </div>

                    <div>
                        <label class="text-sm font-medium" for="review_note">
                            Remarks (optional)
                        </label>
                        <Textarea
                            id="review_note"
                            v-model="form.review_note"
                            rows="3"
                            class="mt-2"
                            placeholder="Anything the staff member should know about this decision."
                        />
                        <InputError
                            class="mt-2"
                            :message="form.errors.review_note"
                        />
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="closeDialog"
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            :variant="
                                mode === 'approve' ? 'default' : 'destructive'
                            "
                            :disabled="form.processing"
                        >
                            {{ mode === 'approve' ? 'Approve' : 'Disapprove' }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
