<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Check, Timer, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import {
    approve,
    reject,
} from '@/actions/App/Http/Controllers/OvertimeApprovalController';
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
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { dashboard } from '@/routes';
import * as overtimeApprovals from '@/routes/overtime-approvals';
import type { OvertimeApprovalRow } from '@/types/overtime';
import { overtimeStatusClass } from '@/types/overtime';

const props = defineProps<{ requests: OvertimeApprovalRow[] }>();

const deciding = ref<OvertimeApprovalRow | null>(null);
const decision = ref<'approve' | 'reject'>('approve');

const form = useForm({ review_note: '' });

const waiting = computed(() => props.requests.filter((row) => row.is_open));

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

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Overtime Approvals', href: overtimeApprovals.index() },
        ],
    },
});
</script>

<template>
    <Head title="Overtime Approvals" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Overtime Approvals"
            :description="`${waiting.length} waiting on you. Each request shows the punches recorded that day.`"
        />

        <Card v-if="requests.length === 0" class="p-10 text-center">
            <Timer class="mx-auto size-8 text-muted-foreground" />
            <p class="mt-3 font-medium">Nothing to review</p>
            <p class="mt-1 text-sm text-muted-foreground">
                Overtime filed by your team appears here.
            </p>
        </Card>

        <Card v-else class="gap-0 overflow-x-auto py-0">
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
                            Reason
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
                            {{ row.reason }}
                            <p
                                v-if="row.review_note"
                                class="mt-1 text-xs text-muted-foreground"
                            >
                                Note: {{ row.review_note }}
                            </p>
                        </td>
                        <td class="px-5 py-3">
                            <span
                                class="rounded-full px-2 py-0.5 text-xs font-medium"
                                :class="overtimeStatusClass(row.status)"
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
                                    @click="open(row, 'reject')"
                                >
                                    <X class="mr-1 size-4" />
                                    Disapprove
                                </Button>
                            </template>
                            <span v-else class="text-xs text-muted-foreground">
                                {{ row.reviewer_name ?? '—' }}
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
                    {{ deciding?.employee_name ?? 'This staff member' }} asked
                    for {{ deciding?.hours }} hours on
                    {{ deciding?.work_date_label }}. The decision is final and
                    they are told the outcome.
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
