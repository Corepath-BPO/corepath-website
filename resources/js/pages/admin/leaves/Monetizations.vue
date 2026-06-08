<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Banknote, Check, FileDown, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import {
    approve,
    reject,
} from '@/actions/App/Http/Controllers/Admin/LeaveMonetizationController';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { dashboard } from '@/routes';
import * as adminLeaveMonetizations from '@/routes/admin/leave-monetizations';
import * as leaveMonetizations from '@/routes/leave-monetizations';

type MonetizationRequest = {
    id: number;
    employee_name: string;
    employee_number: string | null;
    employee_leave_balance: number | null;
    days: number;
    reason: string | null;
    status: string;
    status_label: string;
    review_note: string | null;
    reviewer_name: string | null;
    reviewed_at: string | null;
    leave_balance_before: string | null;
    leave_balance_after: string | null;
    filed_at: string | null;
};

defineProps<{ requests: MonetizationRequest[] }>();

const dialogOpen = ref(false);
const mode = ref<'approve' | 'reject'>('approve');
const current = ref<MonetizationRequest | null>(null);

const form = useForm({ review_note: '' });

const dialogTitle = computed(() =>
    mode.value === 'approve' ? 'Approve Cash-Out' : 'Disapprove Cash-Out',
);

const balancePreview = computed(() => {
    const item = current.value;

    if (!item || item.employee_leave_balance === null) {
        return null;
    }

    const before = item.employee_leave_balance;
    const after = Math.max(0, before - item.days);

    return { before, after };
});

const openReview = (item: MonetizationRequest, action: 'approve' | 'reject') => {
    current.value = item;
    mode.value = action;
    form.reset();
    form.clearErrors();
    dialogOpen.value = true;
};

const submit = () => {
    if (!current.value) {
        return;
    }

    const action = mode.value === 'approve' ? approve : reject;

    form.post(action.url(current.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            dialogOpen.value = false;
        },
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
            {
                title: 'Cash-Out Requests',
                href: adminLeaveMonetizations.index(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Cash-Out Requests" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Leave Cash-Out Requests"
            description="Review and approve staff requests to monetize their leave credits."
        />

        <div
            v-if="requests.length === 0"
            class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-sidebar-border/70 bg-card py-20 text-center dark:border-sidebar-border"
        >
            <div
                class="grid h-12 w-12 place-items-center rounded-full bg-primary/10 text-primary"
            >
                <Banknote class="h-5 w-5" />
            </div>
            <p class="text-sm font-medium">No cash-out requests yet</p>
        </div>

        <div v-else class="space-y-3">
            <article
                v-for="item in requests"
                :key="item.id"
                class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
            >
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="font-semibold">{{ item.employee_name }}</p>
                        <p class="text-xs text-muted-foreground">
                            {{ item.employee_number ?? 'No employee #' }} · Filed
                            {{ item.filed_at }}
                        </p>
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
                    </div>
                </div>

                <div
                    class="mt-4 grid gap-3 border-t border-sidebar-border/60 pt-4 text-sm sm:grid-cols-2"
                >
                    <p>
                        <span class="text-muted-foreground">Days to cash out:</span>
                        <span class="font-semibold">{{ item.days }}</span>
                    </p>
                    <p v-if="item.status === 'pending'">
                        <span class="text-muted-foreground"
                            >Current balance:</span
                        >
                        {{ item.employee_leave_balance ?? '—' }}
                    </p>
                    <p
                        v-else-if="
                            item.leave_balance_before !== null ||
                            item.leave_balance_after !== null
                        "
                    >
                        <span class="text-muted-foreground">Balance:</span>
                        {{ item.leave_balance_before ?? '—' }} →
                        {{ item.leave_balance_after ?? '—' }}
                    </p>
                    <p v-if="item.reason" class="sm:col-span-2">
                        <span class="text-muted-foreground">Reason:</span>
                        {{ item.reason }}
                    </p>
                    <p v-if="item.review_note" class="sm:col-span-2">
                        <span class="text-muted-foreground">Remarks:</span>
                        {{ item.review_note }}
                    </p>
                    <p v-if="item.reviewer_name" class="sm:col-span-2 text-xs text-muted-foreground">
                        Reviewed by {{ item.reviewer_name }}
                        <template v-if="item.reviewed_at"
                            >· {{ item.reviewed_at }}</template
                        >
                    </p>
                </div>

                <div
                    v-if="item.status === 'pending'"
                    class="mt-4 flex justify-end gap-2"
                >
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="openReview(item, 'reject')"
                    >
                        <X class="h-4 w-4" />
                        Disapprove
                    </Button>
                    <Button
                        type="button"
                        size="sm"
                        @click="openReview(item, 'approve')"
                    >
                        <Check class="h-4 w-4" />
                        Approve
                    </Button>
                </div>
            </article>
        </div>

        <Dialog v-model:open="dialogOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>{{ dialogTitle }}</DialogTitle>
                    <DialogDescription v-if="current">
                        {{ current.employee_name }} — {{ current.days }}
                        {{ current.days === 1 ? 'day' : 'days' }}
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submit">
                    <div
                        v-if="mode === 'approve' && balancePreview"
                        class="rounded-md border border-sidebar-border/70 bg-muted/40 px-3 py-2 text-sm dark:border-sidebar-border"
                    >
                        Approving deducts
                        <span class="font-semibold">{{ current?.days }}</span>
                        days — balance
                        <span class="font-semibold">{{
                            balancePreview.before
                        }}</span>
                        →
                        <span class="font-semibold text-primary">{{
                            balancePreview.after
                        }}</span>
                        days.
                    </div>

                    <div>
                        <label class="text-sm font-medium" for="review_note">
                            Remarks (optional)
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
                            @click="dialogOpen = false"
                        >
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="form.processing">
                            {{ mode === 'approve' ? 'Approve' : 'Disapprove' }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
