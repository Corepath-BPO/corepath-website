<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    Banknote,
    Check,
    ClipboardCheck,
    FileDown,
    Search,
    X,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import {
    approve,
    reject,
} from '@/actions/App/Http/Controllers/Admin/LeaveController';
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
import { formatCredits } from '@/lib/leave-credits';
import { dashboard } from '@/routes';
import * as adminLeaveMonetizations from '@/routes/admin/leave-monetizations';
import * as adminLeaveRequests from '@/routes/admin/leave-requests';
import * as leaves from '@/routes/leaves';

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
    days: number;
    reason: string;
    work_covered_by: string | null;
    status: string;
    status_label: string;
    pay_status_label: string | null;
    review_note: string | null;
    reviewer_name: string | null;
    reviewed_at: string | null;
    leave_balance_before: string | null;
    leave_balance_after: string | null;
    filed_at: string | null;
};

const props = defineProps<{ leaveRequests: LeaveRequest[] }>();

const search = ref('');
const statusFilter = ref<'all' | 'pending' | 'approved' | 'rejected'>('all');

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

const creditPreview = computed(() => {
    const leave = current.value;

    if (!leave || leave.employee_leave_balance === null) {
        return null;
    }

    const before = leave.employee_leave_balance;
    const deducts = form.pay_status === 'with_pay';
    const after = deducts ? Math.max(0, before - leave.days) : before;

    return { before, after, deducts };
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

    const onSuccess = () => closeDialog();

    if (mode.value === 'approve') {
        form.post(approve.url(current.value.id), {
            preserveScroll: true,
            onSuccess,
        });

        return;
    }

    form.post(reject.url(current.value.id), {
        preserveScroll: true,
        onSuccess,
    });
};

const formatDate = (iso: string) => {
    const d = new Date(iso + 'T00:00:00');

    return d.toLocaleDateString('en-US', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    });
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

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Leave Requests', href: adminLeaveRequests.index() },
        ],
    },
});
</script>

<template>
    <Head title="Leave Requests" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Leave Requests"
            description="Review and act on employee leave applications."
        >
            <template #actions>
                <Button
                    as-child
                    variant="outline"
                    size="sm"
                    class="border-white/30 bg-white/10 text-white hover:bg-white/20"
                >
                    <Link :href="adminLeaveMonetizations.index().url">
                        <Banknote class="h-4 w-4" />
                        Cash-Out Requests
                    </Link>
                </Button>
            </template>
        </PageHeader>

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
                    placeholder="Search staff…"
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
            <p class="text-sm font-medium">No leave requests yet</p>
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
                                <span class="font-medium text-foreground"
                                    >{{ leave.days }}
                                    {{
                                        leave.days === 1 ? 'day' : 'days'
                                    }}</span
                                >
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <Button as-child variant="outline" size="sm">
                            <a
                                :href="leaves.form(leave.id).url"
                                target="_blank"
                                rel="noopener"
                            >
                                <FileDown class="h-4 w-4" />
                                PDF
                            </a>
                        </Button>
                        <template v-if="leave.status === 'pending'">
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
                        </template>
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
                    <div
                        v-if="
                            leave.leave_balance_before !== null ||
                            leave.leave_balance_after !== null
                        "
                    >
                        <dt class="text-xs font-medium text-muted-foreground">
                            Leave Balance
                        </dt>
                        <dd class="mt-0.5">
                            {{ leave.leave_balance_before ?? '—' }} →
                            {{ leave.leave_balance_after ?? '—' }}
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
                            {{ current.leave_type_label }} ({{ current.days }}
                            {{ current.days === 1 ? 'day' : 'days' }})
                        </DialogDescription>
                    </DialogHeader>

                    <template v-if="mode === 'approve'">
                        <div>
                            <label class="text-sm font-medium" for="pay_status">
                                Pay Status
                            </label>
                            <Select v-model="form.pay_status">
                                <SelectTrigger
                                    id="pay_status"
                                    class="mt-2 w-full"
                                >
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
                        </div>

                        <div
                            v-if="creditPreview"
                            class="rounded-md border border-sidebar-border/70 bg-muted/40 px-3 py-2 text-sm dark:border-sidebar-border"
                        >
                            <template v-if="creditPreview.deducts">
                                Paid leave will deduct
                                <span class="font-semibold"
                                    >{{ current?.days }}
                                    {{
                                        current?.days === 1 ? 'day' : 'days'
                                    }}</span
                                >
                                — balance
                                <span class="font-semibold">{{
                                    formatCredits(creditPreview.before)
                                }}</span>
                                →
                                <span class="font-semibold text-primary">{{
                                    formatCredits(creditPreview.after)
                                }}</span>
                                days.
                            </template>
                            <template v-else>
                                Unpaid leave — credit balance
                                <span class="font-semibold">{{
                                    formatCredits(creditPreview.before)
                                }}</span>
                                days is unaffected.
                            </template>
                        </div>
                    </template>

                    <div>
                        <label class="text-sm font-medium" for="review_note">
                            Remarks
                        </label>
                        <textarea
                            id="review_note"
                            v-model="form.review_note"
                            rows="3"
                            class="mt-2 flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                        ></textarea>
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
                                mode === 'reject' ? 'destructive' : 'default'
                            "
                            :disabled="form.processing"
                        >
                            {{
                                form.processing
                                    ? 'Saving...'
                                    : mode === 'approve'
                                      ? 'Approve'
                                      : 'Disapprove'
                            }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
