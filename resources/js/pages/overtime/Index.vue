<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Plus, Timer, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import {
    destroy,
    store,
} from '@/actions/App/Http/Controllers/OvertimeRequestController';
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
import * as overtime from '@/routes/overtime';
import type { OvertimeRow } from '@/types/overtime';
import { overtimeStatusClass } from '@/types/overtime';

const props = defineProps<{ requests: OvertimeRow[] }>();

const filing = ref(false);

const form = useForm({
    work_date: '',
    started_at: '',
    ended_at: '',
    reason: '',
});

/**
 * What the form is about to ask for, so the hours are visible before the
 * request is filed rather than only after it comes back from the server.
 */
const previewHours = computed<number | null>(() => {
    if (
        !form.started_at ||
        !form.ended_at ||
        form.started_at === form.ended_at
    ) {
        return null;
    }

    const [startHour, startMinute] = form.started_at.split(':').map(Number);
    const [endHour, endMinute] = form.ended_at.split(':').map(Number);
    const minutes = endHour * 60 + endMinute - (startHour * 60 + startMinute);

    // A negative span is overtime that ran past midnight, not a mistake.
    return Math.round(((minutes + (minutes < 0 ? 1440 : 0)) / 60) * 100) / 100;
});

const approvedHours = computed<number>(
    () =>
        Math.round(
            props.requests
                .filter((row) => row.status === 'approved')
                .reduce((total, row) => total + row.hours, 0) * 100,
        ) / 100,
);

const submit = () => {
    form.post(store.url(), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            filing.value = false;
        },
    });
};

const withdraw = (row: OvertimeRow) => {
    router.delete(destroy.url(row.id), { preserveScroll: true });
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Overtime', href: overtime.index() },
        ],
    },
});
</script>

<template>
    <Head title="Overtime" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Overtime"
            description="Ask for extra hours to be approved — before you work them, or after the shift."
        >
            <template #actions>
                <Button
                    type="button"
                    variant="secondary"
                    @click="filing = true"
                >
                    <Plus class="mr-1 size-4" />
                    File overtime
                </Button>
            </template>
        </PageHeader>

        <Card v-if="requests.length === 0" class="p-10 text-center">
            <Timer class="mx-auto size-8 text-muted-foreground" />
            <p class="mt-3 font-medium">No overtime filed</p>
            <p class="mt-1 text-sm text-muted-foreground">
                Requests you file appear here with their decision.
            </p>
            <Button type="button" class="mt-4" @click="filing = true">
                <Plus class="mr-1 size-4" />
                File overtime
            </Button>
        </Card>

        <template v-else>
            <Card class="gap-0 p-5">
                <p
                    class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                >
                    Approved Overtime
                </p>
                <p class="mt-2 text-3xl font-black tabular-nums">
                    {{ approvedHours }}
                    <span class="text-sm font-normal text-muted-foreground">
                        hours
                    </span>
                </p>
            </Card>

            <Card class="gap-0 overflow-x-auto py-0">
                <table class="w-full text-sm">
                    <thead
                        class="border-b border-sidebar-border/60 bg-muted/30"
                    >
                        <tr class="text-xs text-muted-foreground">
                            <th class="px-5 py-3 text-left font-semibold">
                                Overtime date
                            </th>
                            <th class="px-5 py-3 text-left font-semibold">
                                From
                            </th>
                            <th class="px-5 py-3 text-left font-semibold">
                                To
                            </th>
                            <th class="px-5 py-3 text-right font-semibold">
                                Hours
                            </th>
                            <th class="px-5 py-3 text-left font-semibold">
                                Reason
                            </th>
                            <th class="px-5 py-3 text-left font-semibold">
                                Date requested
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
                            <td class="px-5 py-3 whitespace-nowrap">
                                {{ row.work_date_label }}
                            </td>
                            <td
                                class="px-5 py-3 whitespace-nowrap tabular-nums"
                            >
                                {{ row.started_at }}
                            </td>
                            <td
                                class="px-5 py-3 whitespace-nowrap tabular-nums"
                            >
                                {{ row.ended_at }}
                            </td>
                            <td
                                class="px-5 py-3 text-right font-medium tabular-nums"
                            >
                                {{ row.hours }}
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
                                {{ row.filed_at_label ?? '—' }}
                                <p
                                    v-if="row.filed_at_time"
                                    class="text-xs text-muted-foreground tabular-nums"
                                >
                                    {{ row.filed_at_time }}
                                </p>
                            </td>
                            <td class="px-5 py-3">
                                <span
                                    class="rounded-full px-2 py-0.5 text-xs font-medium"
                                    :class="overtimeStatusClass(row.status)"
                                >
                                    {{ row.status_label }}
                                </span>
                                <p
                                    v-if="row.payroll_processed_at"
                                    class="mt-1 text-xs text-muted-foreground"
                                >
                                    Sent to payroll
                                </p>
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
                                <span
                                    v-else
                                    class="text-xs text-muted-foreground"
                                >
                                    {{ row.reviewer_name ?? '—' }}
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </Card>
        </template>
    </div>

    <Dialog v-model:open="filing">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>File overtime</DialogTitle>
                <DialogDescription>
                    This goes to your supervisor, who sees your punches for that
                    day beside it.
                </DialogDescription>
            </DialogHeader>

            <form class="grid gap-4" @submit.prevent="submit">
                <div class="grid gap-2">
                    <Label for="work_date">Date worked</Label>
                    <Input
                        id="work_date"
                        v-model="form.work_date"
                        type="date"
                        required
                    />
                    <InputError :message="form.errors.work_date" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="started_at">From</Label>
                        <Input
                            id="started_at"
                            v-model="form.started_at"
                            type="time"
                            required
                        />
                        <InputError :message="form.errors.started_at" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="ended_at">To</Label>
                        <Input
                            id="ended_at"
                            v-model="form.ended_at"
                            type="time"
                            required
                        />
                        <InputError :message="form.errors.ended_at" />
                    </div>
                </div>

                <p v-if="previewHours" class="text-sm text-muted-foreground">
                    That is
                    <span class="font-medium text-foreground">
                        {{ previewHours }} hours
                    </span>
                    of overtime.
                </p>

                <div class="grid gap-2">
                    <Label for="reason">Why was it needed?</Label>
                    <Textarea
                        id="reason"
                        v-model="form.reason"
                        rows="4"
                        required
                    />
                    <InputError :message="form.errors.reason" />
                </div>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="filing = false"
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
