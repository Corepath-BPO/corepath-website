<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Banknote, Plus, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';
import {
    destroy,
    store,
} from '@/actions/App/Http/Controllers/CashAdvanceController';
import InputError from '@/components/InputError.vue';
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
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { dashboard } from '@/routes';
import * as cashAdvances from '@/routes/cash-advances';

type CashAdvanceRow = {
    id: number;
    amount: number;
    reason: string;
    needed_on: string | null;
    status: string;
    status_label: string;
    review_note: string | null;
    reviewed_at: string | null;
    can_withdraw: boolean;
    created_at: string | null;
};

defineProps<{ requests: CashAdvanceRow[] }>();

const requesting = ref(false);

const form = useForm({
    amount: '',
    reason: '',
    needed_on: '',
});

const submit = () => {
    form.post(store.url(), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            requesting.value = false;
        },
    });
};

const withdraw = (row: CashAdvanceRow) => {
    router.delete(destroy.url(row.id), { preserveScroll: true });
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
            { title: 'Cash Advance', href: cashAdvances.index() },
        ],
    },
});
</script>

<template>
    <Head title="Cash Advance" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Cash Advance"
            description="Ask to draw part of your pay early. Only the approver sees these requests."
        >
            <template #actions>
                <Button
                    type="button"
                    variant="secondary"
                    @click="requesting = true"
                >
                    <Plus class="mr-1 size-4" />
                    Request an advance
                </Button>
            </template>
        </PageHeader>

        <Card v-if="requests.length === 0" class="p-10 text-center">
            <Banknote class="mx-auto size-8 text-muted-foreground" />
            <p class="mt-3 font-medium">You have not requested an advance</p>
            <p class="mt-1 text-sm text-muted-foreground">
                Requests you make appear here with their decision.
            </p>
            <Button type="button" class="mt-4" @click="requesting = true">
                <Plus class="mr-1 size-4" />
                Request an advance
            </Button>
        </Card>

        <Card v-else class="gap-0 overflow-x-auto py-0">
            <table class="w-full text-sm">
                <thead class="border-b border-sidebar-border/60 bg-muted/30">
                    <tr class="text-xs text-muted-foreground">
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
                        <td class="px-5 py-3 text-right">
                            <Button
                                v-if="row.can_withdraw"
                                type="button"
                                variant="outline"
                                size="sm"
                                @click="withdraw(row)"
                            >
                                <Trash2 class="mr-1 size-4" />
                                Withdraw
                            </Button>
                            <span v-else class="text-xs text-muted-foreground">
                                {{ formatDate(row.reviewed_at) }}
                            </span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </Card>
    </div>

    <Dialog v-model:open="requesting">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>Request a cash advance</DialogTitle>
                <DialogDescription>
                    This goes only to the approver. Other administrators cannot
                    see it.
                </DialogDescription>
            </DialogHeader>

            <form class="grid gap-4" @submit.prevent="submit">
                <div class="grid gap-2">
                    <Label for="amount">Amount</Label>
                    <Input
                        id="amount"
                        v-model="form.amount"
                        type="number"
                        step="0.01"
                        min="1"
                        required
                    />
                    <InputError :message="form.errors.amount" />
                </div>

                <div class="grid gap-2">
                    <Label for="reason">What is it for?</Label>
                    <Textarea
                        id="reason"
                        v-model="form.reason"
                        rows="4"
                        required
                    />
                    <InputError :message="form.errors.reason" />
                </div>

                <div class="grid gap-2">
                    <Label for="needed_on">Needed by (optional)</Label>
                    <Input
                        id="needed_on"
                        v-model="form.needed_on"
                        type="date"
                    />
                    <InputError :message="form.errors.needed_on" />
                </div>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="requesting = false"
                    >
                        Cancel
                    </Button>
                    <Button type="submit" :disabled="form.processing">
                        Submit request
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
