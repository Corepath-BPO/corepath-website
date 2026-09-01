<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Banknote, Check, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import {
    approve,
    decline,
} from '@/actions/App/Http/Controllers/CashAdvanceApprovalController';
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
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { dashboard } from '@/routes';
import * as approvals from '@/routes/cash-advances/approvals';

type ApprovalRow = {
    id: number;
    requester_name: string | null;
    employee_number: string | null;
    amount: number;
    reason: string;
    needed_on: string | null;
    status: string;
    status_label: string;
    is_open: boolean;
    review_note: string | null;
    reviewer_name: string | null;
    reviewed_at: string | null;
    created_at: string | null;
};

const props = defineProps<{ requests: ApprovalRow[] }>();

const deciding = ref<ApprovalRow | null>(null);
const decision = ref<'approve' | 'decline'>('approve');

const form = useForm({ review_note: '' });

const waiting = computed(() => props.requests.filter((row) => row.is_open));

const open = (row: ApprovalRow, choice: 'approve' | 'decline') => {
    deciding.value = row;
    decision.value = choice;
    form.reset();
};

const submit = () => {
    if (!deciding.value) {
        return;
    }

    const action = decision.value === 'approve' ? approve : decline;

    form.post(action.url(deciding.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            deciding.value = null;
            form.reset();
        },
    });
};

const formatAmount = (value: number): string =>
    new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP',
    }).format(value);

const formatDate = (value: string | null): string =>
    value
        ? new Date(value).toLocaleDateString(undefined, {
              year: 'numeric',
              month: 'short',
              day: 'numeric',
          })
        : '—';

const statusClass = (status: string): string => {
    if (status === 'approved') {
        return 'bg-emerald-500/10 text-emerald-600';
    }

    if (status === 'declined') {
        return 'bg-destructive/10 text-destructive';
    }

    return 'bg-amber-500/10 text-amber-600';
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Cash Advance Approvals', href: approvals.index() },
        ],
    },
});
</script>

<template>
    <Head title="Cash Advance Approvals" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Cash Advance Approvals"
            :description="`${waiting.length} waiting on you. These requests are visible only to you.`"
        />

        <Card v-if="requests.length === 0" class="p-10 text-center">
            <Banknote class="mx-auto size-8 text-muted-foreground" />
            <p class="mt-3 font-medium">No requests yet</p>
            <p class="mt-1 text-sm text-muted-foreground">
                Cash advance requests appear here as staff submit them.
            </p>
        </Card>

        <Card v-else class="gap-0 overflow-x-auto py-0">
            <table class="w-full text-sm">
                <thead class="border-b border-sidebar-border/60 bg-muted/30">
                    <tr class="text-xs text-muted-foreground">
                        <th class="px-5 py-3 text-left font-semibold">
                            Employee
                        </th>
                        <th class="px-5 py-3 text-right font-semibold">
                            Amount
                        </th>
                        <th class="px-5 py-3 text-left font-semibold">
                            Reason
                        </th>
                        <th class="px-5 py-3 text-left font-semibold">
                            Needed by
                        </th>
                        <th class="px-5 py-3 text-left font-semibold">
                            Status
                        </th>
                        <th class="px-5 py-3 text-right font-semibold">
                            Actions
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-sidebar-border/60">
                    <tr
                        v-for="row in requests"
                        :key="row.id"
                        class="hover:bg-muted/20"
                    >
                        <td class="px-5 py-3">
                            <p class="font-medium">
                                {{ row.requester_name ?? 'Account removed' }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                {{ row.employee_number ?? 'No employee #' }}
                            </p>
                        </td>
                        <td
                            class="px-5 py-3 text-right font-semibold whitespace-nowrap tabular-nums"
                        >
                            {{ formatAmount(row.amount) }}
                        </td>
                        <td class="px-5 py-3">
                            {{ row.reason }}
                            <p
                                v-if="row.review_note"
                                class="mt-1 text-xs text-muted-foreground"
                            >
                                Note: {{ row.review_note }}
                            </p>
                        </td>
                        <td class="px-5 py-3 whitespace-nowrap">
                            {{ formatDate(row.needed_on) }}
                        </td>
                        <td class="px-5 py-3">
                            <span
                                class="rounded-full px-2 py-0.5 text-xs font-medium"
                                :class="statusClass(row.status)"
                            >
                                {{ row.status_label }}
                            </span>
                        </td>
                        <td class="px-5 py-3 text-right whitespace-nowrap">
                            <template v-if="row.is_open">
                                <Button
                                    type="button"
                                    size="sm"
                                    @click="open(row, 'approve')"
                                >
                                    <Check class="mr-1 size-4" />
                                    Approve
                                </Button>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    class="ml-2"
                                    @click="open(row, 'decline')"
                                >
                                    <X class="mr-1 size-4" />
                                    Decline
                                </Button>
                            </template>
                            <span v-else class="text-xs text-muted-foreground">
                                {{ row.reviewer_name ?? '—' }},
                                {{ formatDate(row.reviewed_at) }}
                            </span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </Card>
    </div>

    <Dialog :open="deciding !== null" @update:open="deciding = null">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>
                    {{
                        decision === 'approve'
                            ? 'Approve this request?'
                            : 'Decline this request?'
                    }}
                </DialogTitle>
                <DialogDescription>
                    {{ deciding?.requester_name ?? 'This staff member' }} asked
                    for {{ deciding ? formatAmount(deciding.amount) : '' }}. The
                    decision is final and they are told the outcome.
                </DialogDescription>
            </DialogHeader>

            <form class="grid gap-4" @submit.prevent="submit">
                <div class="grid gap-2">
                    <Label for="review_note">Note (optional)</Label>
                    <Textarea
                        id="review_note"
                        v-model="form.review_note"
                        rows="3"
                    />
                </div>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="deciding = null"
                    >
                        Cancel
                    </Button>
                    <Button type="submit" :disabled="form.processing">
                        {{ decision === 'approve' ? 'Approve' : 'Decline' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
