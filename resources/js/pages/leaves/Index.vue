<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    Banknote,
    CalendarDays,
    FileDown,
    History,
    Plus,
    Trash2,
    Wallet,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import {
    destroy as monetizeDestroy,
    store as monetizeStore,
} from '@/actions/App/Http/Controllers/LeaveMonetizationController';
import {
    destroy,
    store,
} from '@/actions/App/Http/Controllers/LeaveRequestController';
import InputError from '@/components/InputError.vue';
import LeaveCreditHistory from '@/components/leaves/LeaveCreditHistory.vue';
import PageHeader from '@/components/PageHeader.vue';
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
import { useConfirm } from '@/composables/useConfirm';
import { formatCredits, formatDays } from '@/lib/leave-credits';
import { dashboard } from '@/routes';
import * as leaveMonetizations from '@/routes/leave-monetizations';
import * as leaves from '@/routes/leaves';
import type { LeaveCredit, LeavePolicy } from '@/types/leave-credits';

const { confirm } = useConfirm();

type LeaveRequest = {
    id: number;
    leave_type: string;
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

type Monetization = {
    id: number;
    days: number;
    reason: string | null;
    status: string;
    status_label: string;
    review_note: string | null;
    reviewer_name: string | null;
    reviewed_at: string | null;
    leave_balance_after: string | null;
    filed_at: string | null;
};

const props = defineProps<{
    leaveRequests: LeaveRequest[];
    leaveTypes: { value: string; label: string }[];
    dayPortions: { value: string; label: string; day_value: number }[];
    leaveBalance: number | null;
    monetizations: Monetization[];
    leaveCredits: LeaveCredit[];
    leavePolicy: LeavePolicy & {
        accrued_ytd: number;
        next_accrual_on: string;
    };
}>();

const historyOpen = ref(false);

const dialogOpen = ref(false);

const form = useForm({
    leave_type: 'vacation',
    leave_type_other: '',
    start_date: '',
    end_date: '',
    day_portion: 'whole_day',
    reason: '',
    work_covered_by: '',
});

/** Whole days between the two dates, inclusive; 0 while the range is unusable. */
const wholeDays = computed(() => {
    if (!form.start_date || !form.end_date) {
        return 0;
    }

    const start = new Date(form.start_date + 'T00:00:00');
    const end = new Date(form.end_date + 'T00:00:00');

    if (end < start) {
        return 0;
    }

    return Math.round((end.getTime() - start.getTime()) / 86400000) + 1;
});

/**
 * A half day is anchored to one date, so the portion is only offered while
 * the range is a single day -- and reset the moment it stops being one, or a
 * range silently carries a morning-only portion the server will reject.
 */
const isSingleDay = computed(() => wholeDays.value === 1);

watch(isSingleDay, (single) => {
    if (!single) {
        form.day_portion = 'whole_day';
    }
});

const totalDays = computed(() => {
    if (wholeDays.value === 0) {
        return 0;
    }

    if (!isSingleDay.value) {
        return wholeDays.value;
    }

    return (
        props.dayPortions.find((portion) => portion.value === form.day_portion)
            ?.day_value ?? 1
    );
});

const availableCredits = computed(() => props.leaveBalance ?? 0);

const creditShortfall = computed(() =>
    Math.max(0, totalDays.value - availableCredits.value),
);

const openCreate = () => {
    form.reset();
    form.leave_type = 'vacation';
    form.day_portion = 'whole_day';
    dialogOpen.value = true;
};

const closeDialog = () => {
    dialogOpen.value = false;
    form.reset();
    form.leave_type = 'vacation';
    form.day_portion = 'whole_day';
};

const submit = () => {
    form.post(store.url(), {
        preserveScroll: true,
        onSuccess: () => closeDialog(),
    });
};

const withdraw = async (leave: LeaveRequest) => {
    const ok = await confirm({
        title: 'Withdraw leave application?',
        message: 'This cancels your pending leave request.',
        confirmLabel: 'Withdraw',
    });

    if (!ok) {
        return;
    }

    router.delete(destroy.url(leave.id), { preserveScroll: true });
};

// --- Monetize (cash out) leave credits ---
const monetizeDialogOpen = ref(false);
const monetizeForm = useForm({ days: '' as number | '', reason: '' });

const openMonetize = () => {
    monetizeForm.reset();
    monetizeForm.clearErrors();
    monetizeDialogOpen.value = true;
};

const submitMonetize = () => {
    monetizeForm.post(monetizeStore.url(), {
        preserveScroll: true,
        onSuccess: () => {
            monetizeDialogOpen.value = false;
            monetizeForm.reset();
        },
    });
};

const withdrawMonetization = async (item: Monetization) => {
    const ok = await confirm({
        title: 'Withdraw cash-out request?',
        message: 'This cancels your pending leave monetization request.',
        confirmLabel: 'Withdraw',
    });

    if (!ok) {
        return;
    }

    router.delete(monetizeDestroy.url(item.id), { preserveScroll: true });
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
            { title: 'Leaves', href: leaves.index() },
        ],
    },
});
</script>

<template>
    <Head title="Leaves" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Leaves"
            description="Apply for leave and track the status of your applications."
        >
            <template #actions>
                <Button
                    type="button"
                    variant="outline"
                    class="border-white/30 bg-white/10 text-white hover:bg-white/20 hover:text-white"
                    @click="openMonetize"
                >
                    <Banknote class="h-4 w-4" />
                    Monetize Credits
                </Button>
                <Button type="button" variant="secondary" @click="openCreate">
                    <Plus class="h-4 w-4" />
                    Apply for Leave
                </Button>
            </template>
        </PageHeader>

        <Card class="gap-0 p-5">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div
                        class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-primary/10 text-primary"
                    >
                        <Wallet class="h-5 w-5" />
                    </div>
                    <div>
                        <p class="text-sm font-medium">Your Leave Credits</p>
                        <p
                            class="text-2xl font-bold tracking-tight"
                            :class="
                                availableCredits < 0 ? 'text-destructive' : ''
                            "
                        >
                            {{ formatCredits(availableCredits)
                            }}<span
                                class="ml-1 text-sm font-normal text-muted-foreground"
                                >{{
                                    availableCredits < 0
                                        ? 'days owed'
                                        : 'days available'
                                }}</span
                            >
                        </p>
                        <p class="text-xs text-muted-foreground">
                            You earn
                            {{ formatCredits(leavePolicy.monthly_rate) }} days a
                            month ·
                            {{ formatCredits(leavePolicy.accrued_ytd) }} accrued
                            this year, next on
                            {{ leavePolicy.next_accrual_on }}
                        </p>
                    </div>
                </div>
                <Button
                    type="button"
                    variant="outline"
                    @click="historyOpen = !historyOpen"
                >
                    <History class="h-4 w-4" />
                    {{ historyOpen ? 'Hide' : 'View' }} credit history
                </Button>
            </div>

            <div
                v-if="historyOpen"
                class="mt-5 border-t border-sidebar-border/60 pt-5"
            >
                <LeaveCreditHistory
                    :credits="leaveCredits"
                    empty-label="No credit movements yet. Your monthly accrual and any approved leave will show up here."
                />
            </div>
        </Card>

        <div
            v-if="leaveRequests.length === 0"
            class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-sidebar-border/70 bg-card py-20 text-center dark:border-sidebar-border"
        >
            <div
                class="grid h-12 w-12 place-items-center rounded-full bg-primary/10 text-primary"
            >
                <CalendarDays class="h-5 w-5" />
            </div>
            <p class="text-sm font-medium">No leave applications yet</p>
            <Button type="button" class="mt-2" @click="openCreate">
                <Plus class="h-4 w-4" />
                Apply for Leave
            </Button>
        </div>

        <div v-else class="grid gap-4">
            <article
                v-for="leave in leaveRequests"
                :key="leave.id"
                class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
            >
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="font-semibold">
                                {{ leave.leave_type_label
                                }}<template v-if="leave.leave_type_other">
                                    — {{ leave.leave_type_other }}</template
                                >
                            </h2>
                            <span
                                :class="[
                                    'rounded-full px-2.5 py-1 text-xs font-medium',
                                    statusTone(leave.status),
                                ]"
                            >
                                {{ leave.status_label }}
                            </span>
                            <span
                                v-if="leave.pay_status_label"
                                class="text-xs text-muted-foreground"
                            >
                                {{ leave.pay_status_label }}
                            </span>
                        </div>
                        <p class="mt-1 text-sm text-muted-foreground">
                            <template
                                v-if="leave.start_date === leave.end_date"
                            >
                                {{ formatDate(leave.start_date) }}
                            </template>
                            <template v-else>
                                {{ formatDate(leave.start_date) }} –
                                {{ formatDate(leave.end_date) }}
                            </template>
                            ·
                            <span class="font-medium text-foreground">{{
                                formatDays(leave.days)
                            }}</span>
                            <template v-if="leave.day_portion !== 'whole_day'">
                                · {{ leave.day_portion_label }}
                            </template>
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <a
                            :href="leaves.form(leave.id).url"
                            target="_blank"
                            rel="noopener"
                            class="inline-flex items-center gap-1.5 rounded-md border border-input bg-transparent px-3 py-1.5 text-xs font-medium shadow-xs transition hover:bg-accent"
                        >
                            <FileDown class="h-4 w-4" />
                            PDF
                        </a>
                        <Button
                            v-if="leave.status === 'pending'"
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="withdraw(leave)"
                        >
                            <Trash2 class="h-4 w-4" />
                            Withdraw
                        </Button>
                    </div>
                </div>

                <div
                    class="mt-4 space-y-2 border-t border-sidebar-border/60 pt-4 text-sm"
                >
                    <p>
                        <span class="text-muted-foreground">Reason:</span>
                        {{ leave.reason }}
                    </p>
                    <p v-if="leave.work_covered_by">
                        <span class="text-muted-foreground"
                            >Work covered by:</span
                        >
                        {{ leave.work_covered_by }}
                    </p>
                    <p
                        v-if="
                            leave.charged_days !== null &&
                            leave.charged_days !== leave.days
                        "
                    >
                        <span class="text-muted-foreground"
                            >Charged to credits:</span
                        >
                        {{ formatDays(leave.charged_days) }} of the
                        {{ formatDays(leave.days) }} filed
                    </p>
                    <p v-if="leave.review_note">
                        <span class="text-muted-foreground">HR remarks:</span>
                        {{ leave.review_note }}
                    </p>
                </div>
            </article>
        </div>

        <!-- Cash-out (monetization) requests -->
        <div v-if="monetizations.length > 0" class="space-y-3">
            <h2 class="text-sm font-semibold text-muted-foreground">
                Leave Credit Cash-Outs
            </h2>
            <article
                v-for="item in monetizations"
                :key="item.id"
                class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
            >
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div
                            class="grid h-10 w-10 place-items-center rounded-full bg-primary/10 text-primary"
                        >
                            <Banknote class="h-5 w-5" />
                        </div>
                        <div>
                            <p class="font-semibold">
                                {{ item.days }}
                                {{ item.days === 1 ? 'day' : 'days' }} cash-out
                            </p>
                            <p class="text-xs text-muted-foreground">
                                Filed {{ item.filed_at }}
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span
                            :class="[
                                'rounded-full px-2.5 py-1 text-xs font-medium',
                                statusTone(item.status),
                            ]"
                        >
                            {{ item.status_label }}
                        </span>
                        <a
                            :href="leaveMonetizations.form(item.id).url"
                            target="_blank"
                            rel="noopener"
                            class="inline-flex items-center gap-1.5 rounded-md border border-input bg-transparent px-3 py-1.5 text-xs font-medium shadow-xs transition hover:bg-accent"
                        >
                            <FileDown class="h-4 w-4" />
                            PDF
                        </a>
                        <Button
                            v-if="item.status === 'pending'"
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="withdrawMonetization(item)"
                        >
                            <Trash2 class="h-4 w-4" />
                            Withdraw
                        </Button>
                    </div>
                </div>
                <div
                    v-if="item.reason || item.review_note"
                    class="mt-4 space-y-2 border-t border-sidebar-border/60 pt-4 text-sm"
                >
                    <p v-if="item.reason">
                        <span class="text-muted-foreground">Reason:</span>
                        {{ item.reason }}
                    </p>
                    <p v-if="item.review_note">
                        <span class="text-muted-foreground">HR remarks:</span>
                        {{ item.review_note }}
                    </p>
                </div>
            </article>
        </div>

        <Dialog v-model:open="monetizeDialogOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Monetize Leave Credits</DialogTitle>
                    <DialogDescription>
                        Request to cash out unused leave credits. An admin will
                        review and approve before any deduction.
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submitMonetize">
                    <div
                        class="flex items-center justify-between rounded-md border border-sidebar-border/70 bg-muted/40 px-3 py-2 text-sm dark:border-sidebar-border"
                    >
                        <span class="text-muted-foreground"
                            >Available credits</span
                        >
                        <span class="font-semibold"
                            >{{ formatCredits(availableCredits) }} days</span
                        >
                    </div>

                    <div>
                        <label class="text-sm font-medium" for="monetize_days">
                            Days to cash out
                        </label>
                        <Input
                            id="monetize_days"
                            v-model="monetizeForm.days"
                            type="number"
                            step="0.5"
                            min="0.5"
                            :max="availableCredits"
                            class="mt-2"
                        />
                        <InputError
                            class="mt-2"
                            :message="monetizeForm.errors.days"
                        />
                    </div>

                    <div>
                        <label
                            class="text-sm font-medium"
                            for="monetize_reason"
                        >
                            Reason (optional)
                        </label>
                        <textarea
                            id="monetize_reason"
                            v-model="monetizeForm.reason"
                            rows="3"
                            class="mt-2 flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                        ></textarea>
                        <InputError
                            class="mt-2"
                            :message="monetizeForm.errors.reason"
                        />
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="monetizeDialogOpen = false"
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            :disabled="
                                monetizeForm.processing || availableCredits <= 0
                            "
                        >
                            Submit Request
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <Dialog
            :open="dialogOpen"
            @update:open="(v) => (v ? (dialogOpen = true) : closeDialog())"
        >
            <DialogContent class="sm:max-w-xl">
                <form class="space-y-5" @submit.prevent="submit">
                    <DialogHeader>
                        <DialogTitle>Leave Application</DialogTitle>
                        <DialogDescription>
                            Submit your leave details for HR review.
                        </DialogDescription>
                    </DialogHeader>

                    <div>
                        <label class="text-sm font-medium" for="leave_type">
                            Type of Leave
                        </label>
                        <Select v-model="form.leave_type">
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
                        <InputError
                            class="mt-2"
                            :message="form.errors.leave_type"
                        />
                    </div>

                    <div v-if="form.leave_type === 'others'">
                        <label
                            class="text-sm font-medium"
                            for="leave_type_other"
                        >
                            Please specify
                        </label>
                        <Input
                            id="leave_type_other"
                            v-model="form.leave_type_other"
                            class="mt-2"
                        />
                        <InputError
                            class="mt-2"
                            :message="form.errors.leave_type_other"
                        />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="text-sm font-medium" for="start_date">
                                From
                            </label>
                            <Input
                                id="start_date"
                                v-model="form.start_date"
                                type="date"
                                class="mt-2"
                            />
                            <InputError
                                class="mt-2"
                                :message="form.errors.start_date"
                            />
                        </div>
                        <div>
                            <label class="text-sm font-medium" for="end_date">
                                To
                            </label>
                            <Input
                                id="end_date"
                                v-model="form.end_date"
                                type="date"
                                class="mt-2"
                            />
                            <InputError
                                class="mt-2"
                                :message="form.errors.end_date"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="text-sm font-medium" for="day_portion">
                            Duration
                        </label>
                        <Select
                            v-model="form.day_portion"
                            :disabled="!isSingleDay"
                        >
                            <SelectTrigger id="day_portion" class="mt-2 w-full">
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
                        <p class="mt-2 text-xs text-muted-foreground">
                            {{
                                isSingleDay
                                    ? 'A half day costs half a leave credit.'
                                    : 'Half days cover a single date — set the same From and To date to take one.'
                            }}
                        </p>
                        <InputError
                            class="mt-2"
                            :message="form.errors.day_portion"
                        />
                    </div>

                    <div
                        class="rounded-md border border-sidebar-border/70 bg-muted/40 px-3 py-2 text-sm dark:border-sidebar-border"
                    >
                        <div class="flex items-center justify-between">
                            <span class="text-muted-foreground"
                                >Leave credits available</span
                            >
                            <span class="font-semibold"
                                >{{
                                    formatCredits(availableCredits)
                                }}
                                days</span
                            >
                        </div>
                        <div
                            v-if="totalDays > 0"
                            class="mt-1 flex items-center justify-between"
                        >
                            <span class="text-muted-foreground"
                                >This request</span
                            >
                            <span class="font-semibold">{{
                                formatDays(totalDays)
                            }}</span>
                        </div>
                        <p
                            v-if="totalDays > 0 && creditShortfall > 0"
                            class="mt-2 rounded bg-amber-500/10 px-2 py-1.5 text-xs font-medium text-amber-700 dark:text-amber-400"
                        >
                            ⚠️ You only have
                            {{ formatCredits(availableCredits) }} credits.
                            {{ formatCredits(creditShortfall) }} of these
                            {{ formatDays(totalDays) }} may be approved as
                            unpaid leave — or approved with pay, leaving you
                            owing {{ formatCredits(creditShortfall) }} days,
                            earned back from your monthly accrual.
                        </p>
                    </div>

                    <div>
                        <label class="text-sm font-medium" for="reason">
                            Reason for Leave
                        </label>
                        <textarea
                            id="reason"
                            v-model="form.reason"
                            rows="3"
                            class="mt-2 flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                        ></textarea>
                        <InputError
                            class="mt-2"
                            :message="form.errors.reason"
                        />
                    </div>

                    <div>
                        <label
                            class="text-sm font-medium"
                            for="work_covered_by"
                        >
                            Work Covered By
                        </label>
                        <Input
                            id="work_covered_by"
                            v-model="form.work_covered_by"
                            class="mt-2"
                            placeholder="Colleague who will cover your tasks"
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
                        <Button type="submit" :disabled="form.processing">
                            {{ form.processing ? 'Submitting...' : 'Submit' }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
