<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { BadgeCheck, Check, Undo2, X } from 'lucide-vue-next';
import { ref, watch } from 'vue';
import {
    approve,
    process,
    reject,
} from '@/actions/App/Http/Controllers/Admin/OvertimeRequestController';
import OvertimeAttendance from '@/components/OvertimeAttendance.vue';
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
import * as adminOvertimeRequests from '@/routes/admin/overtime-requests';
import type { OvertimeApprovalRow } from '@/types/overtime';
import { overtimeStatusClass } from '@/types/overtime';

const props = defineProps<{
    from: string;
    to: string;
    requests: OvertimeApprovalRow[];
    totals: {
        pending: number;
        approved_hours: number;
        awaiting_payroll: number;
        awaiting_payroll_hours: number;
    };
}>();

const from = ref(props.from);
const to = ref(props.to);

const deciding = ref<OvertimeApprovalRow | null>(null);
const decision = ref<'approve' | 'reject'>('approve');

const form = useForm({ review_note: '' });

watch([from, to], ([newFrom, newTo]) => {
    if (newFrom && newTo) {
        router.get(
            adminOvertimeRequests.index().url,
            { from: newFrom, to: newTo },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }
});

const open = (row: OvertimeApprovalRow, choice: 'approve' | 'reject') => {
    deciding.value = row;
    decision.value = choice;
    form.reset();
};

const submit = () => {
    if (!deciding.value) {
        return;
    }

    const action = decision.value === 'approve' ? approve : reject;

    form.post(action.url(deciding.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            deciding.value = null;
            form.reset();
        },
    });
};

const togglePayroll = (row: OvertimeApprovalRow) => {
    router.post(process.url(row.id), {}, { preserveScroll: true });
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            {
                title: 'Overtime Requests',
                href: adminOvertimeRequests.index(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Overtime Requests" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Overtime Requests"
            description="Every request in the period. Supervisors decide these; you can step in and tick approved hours off for payroll."
        />

        <div class="flex flex-wrap items-end justify-end gap-2">
            <div>
                <label
                    class="text-xs font-medium text-muted-foreground"
                    for="from"
                >
                    From
                </label>
                <Input id="from" v-model="from" type="date" class="mt-1" />
            </div>
            <div>
                <label
                    class="text-xs font-medium text-muted-foreground"
                    for="to"
                >
                    To
                </label>
                <Input id="to" v-model="to" type="date" class="mt-1" />
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <Card class="gap-0 p-5">
                <p
                    class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                >
                    Awaiting a Decision
                </p>
                <p class="mt-2 text-3xl font-black">{{ totals.pending }}</p>
            </Card>
            <Card class="gap-0 p-5">
                <p
                    class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                >
                    Approved Hours
                </p>
                <p class="mt-2 text-3xl font-black tabular-nums">
                    {{ totals.approved_hours }}
                </p>
            </Card>
            <Card class="gap-0 p-5">
                <p
                    class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                >
                    Not Yet Sent to Payroll
                </p>
                <p class="mt-2 text-3xl font-black tabular-nums">
                    {{ totals.awaiting_payroll_hours }}
                    <span class="text-sm font-normal text-muted-foreground">
                        hrs / {{ totals.awaiting_payroll }}
                    </span>
                </p>
            </Card>
        </div>

        <Card class="gap-0 overflow-x-auto py-0">
            <table class="w-full text-sm">
                <thead class="border-b border-sidebar-border/60 bg-muted/30">
                    <tr class="text-xs text-muted-foreground">
                        <th class="px-5 py-3 text-left font-semibold">
                            Employee
                        </th>
                        <th class="px-5 py-3 text-left font-semibold">
                            Date requested
                        </th>
                        <th class="px-5 py-3 text-left font-semibold">
                            Overtime date
                        </th>
                        <th class="px-5 py-3 text-right font-semibold">
                            Hours
                        </th>
                        <th class="px-5 py-3 text-left font-semibold">
                            Recorded that day
                        </th>
                        <th class="px-5 py-3 text-left font-semibold">
                            Status
                        </th>
                        <th class="px-5 py-3 text-left font-semibold">
                            Payroll
                        </th>
                        <th class="px-5 py-3 text-right font-semibold">
                            Actions
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-sidebar-border/60">
                    <tr v-if="requests.length === 0">
                        <td
                            colspan="8"
                            class="px-5 py-10 text-center text-sm text-muted-foreground"
                        >
                            No overtime filed for this period.
                        </td>
                    </tr>
                    <tr
                        v-for="row in requests"
                        :key="row.id"
                        class="hover:bg-muted/20"
                    >
                        <td class="px-5 py-3">
                            <p class="font-medium">
                                {{ row.employee_name ?? 'Account removed' }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                {{ row.employee_number ?? 'No employee #' }}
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
                        <td class="px-5 py-3 whitespace-nowrap">
                            {{ row.work_date_label }}
                            <p
                                class="text-xs text-muted-foreground tabular-nums"
                            >
                                {{ row.started_at }} – {{ row.ended_at }}
                            </p>
                        </td>
                        <td
                            class="px-5 py-3 text-right font-semibold tabular-nums"
                        >
                            {{ row.hours }}
                        </td>
                        <td class="px-5 py-3">
                            <OvertimeAttendance :attendance="row.attendance" />
                        </td>
                        <td class="px-5 py-3">
                            <span
                                class="rounded-full px-2 py-0.5 text-xs font-medium"
                                :class="overtimeStatusClass(row.status)"
                            >
                                {{ row.status_label }}
                            </span>
                            <p
                                v-if="row.reviewer_name"
                                class="mt-1 text-xs text-muted-foreground"
                            >
                                {{ row.reviewer_name }}
                            </p>
                        </td>
                        <td class="px-5 py-3">
                            <span
                                v-if="row.payroll_processed_at"
                                class="inline-flex items-center gap-1 text-xs font-medium text-emerald-600"
                            >
                                <BadgeCheck class="size-3.5" />
                                Sent
                            </span>
                            <span
                                v-else-if="row.status === 'approved'"
                                class="text-xs text-muted-foreground"
                            >
                                Not sent
                            </span>
                            <span v-else class="text-xs text-muted-foreground">
                                —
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
                                    @click="open(row, 'reject')"
                                >
                                    <X class="mr-1 size-4" />
                                    Disapprove
                                </Button>
                            </template>
                            <Button
                                v-else-if="row.status === 'approved'"
                                type="button"
                                variant="outline"
                                size="sm"
                                @click="togglePayroll(row)"
                            >
                                <component
                                    :is="
                                        row.payroll_processed_at
                                            ? Undo2
                                            : BadgeCheck
                                    "
                                    class="mr-1 size-4"
                                />
                                {{
                                    row.payroll_processed_at
                                        ? 'Undo'
                                        : 'Mark processed'
                                }}
                            </Button>
                            <span v-else class="text-xs text-muted-foreground">
                                —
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
                            ? 'Approve this overtime?'
                            : 'Disapprove this overtime?'
                    }}
                </DialogTitle>
                <DialogDescription>
                    You are deciding this in place of
                    {{ deciding?.employee_name ?? 'the employee' }}'s
                    supervisor. They are told the outcome either way.
                </DialogDescription>
            </DialogHeader>

            <p
                v-if="
                    deciding &&
                    decision === 'approve' &&
                    !deciding.attendance.covers_request
                "
                class="rounded-md bg-amber-500/10 px-3 py-2 text-sm text-amber-700 dark:text-amber-500"
            >
                Only {{ deciding.attendance.covered }} of this window was
                actually punched.
            </p>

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
                        {{ decision === 'approve' ? 'Approve' : 'Disapprove' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
