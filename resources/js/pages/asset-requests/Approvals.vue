<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Check, Laptop, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import {
    endorse,
    reject,
} from '@/actions/App/Http/Controllers/AssetRequestApprovalController';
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
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { dashboard } from '@/routes';
import * as assetApprovals from '@/routes/asset-approvals';

type AssetApprovalRow = {
    id: number;
    employee_name: string | null;
    employee_photo: string | null;
    employee_number: string | null;
    items: string[];
    note: string | null;
    submitted_at: string;
    awaiting_me: boolean;
    status_label: string;
    endorsed_by: string | null;
    endorsement_note: string | null;
    decision_reason: string | null;
};

const props = defineProps<{ requests: AssetApprovalRow[] }>();

/** The request open in the details modal. */
const viewing = ref<AssetApprovalRow | null>(null);
const deciding = ref<AssetApprovalRow | null>(null);
const decision = ref<'endorse' | 'reject'>('endorse');
const endorseForm = useForm({ endorsement_note: '' });
const rejectForm = useForm({ decision_reason: '' });

const waiting = computed(() => props.requests.filter((row) => row.awaiting_me));

const open = (row: AssetApprovalRow, choice: 'endorse' | 'reject') => {
    viewing.value = null;
    deciding.value = row;
    decision.value = choice;
};

const closeDialog = () => {
    deciding.value = null;
    endorseForm.reset();
    endorseForm.clearErrors();
    rejectForm.reset();
    rejectForm.clearErrors();
};

const submit = () => {
    if (!deciding.value) {
        return;
    }

    const options = { preserveScroll: true, onSuccess: closeDialog };

    if (decision.value === 'endorse') {
        endorseForm.post(endorse.url(deciding.value.id), options);
    } else {
        rejectForm.post(reject.url(deciding.value.id), options);
    }
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Asset Approvals', href: assetApprovals.index() },
        ],
    },
});
</script>

<template>
    <Head title="Asset Approvals" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Asset Approvals"
            :description="`${waiting.length} waiting on you. Endorsed requests go to Inventory, who decide what to issue.`"
        />

        <Card v-if="requests.length === 0" class="p-10 text-center">
            <Laptop class="mx-auto size-8 text-muted-foreground" />
            <p class="mt-3 font-medium">Nothing to review</p>
            <p class="mt-1 text-sm text-muted-foreground">
                Equipment and access requests from your team appear here.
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
                            Requested
                        </th>
                        <th class="px-5 py-3 text-left font-semibold">
                            Submitted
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
                        class="cursor-pointer hover:bg-muted/20"
                        @click="viewing = row"
                    >
                        <td class="px-5 py-3">
                            <span class="flex items-center gap-2.5">
                                <StaffAvatar
                                    :name="row.employee_name"
                                    :photo="row.employee_photo"
                                    size="size-8"
                                />
                                <span>
                                    <p class="font-medium">
                                        {{
                                            row.employee_name ??
                                            'Account removed'
                                        }}
                                    </p>
                                    <p class="text-xs text-muted-foreground">
                                        {{
                                            row.employee_number ??
                                            'No employee #'
                                        }}
                                    </p>
                                </span>
                            </span>
                        </td>
                        <td class="px-5 py-3">
                            <p>{{ row.items.join(', ') || '—' }}</p>
                        </td>
                        <td class="px-5 py-3 text-muted-foreground">
                            {{ row.submitted_at }}
                        </td>
                        <td class="px-5 py-3">
                            <Badge
                                :variant="
                                    row.awaiting_me ? 'secondary' : 'outline'
                                "
                            >
                                {{ row.status_label }}
                            </Badge>
                            <p
                                v-if="row.endorsed_by"
                                class="mt-1 text-xs text-muted-foreground"
                            >
                                Endorsed by {{ row.endorsed_by }}
                            </p>
                        </td>
                        <td
                            class="px-5 py-3 text-right whitespace-nowrap"
                            @click.stop
                        >
                            <template v-if="row.awaiting_me">
                                <Button
                                    type="button"
                                    size="sm"
                                    @click="open(row, 'endorse')"
                                >
                                    <Check class="mr-1 size-4" />
                                    Endorse
                                </Button>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    class="ml-2"
                                    @click="open(row, 'reject')"
                                >
                                    <X class="mr-1 size-4" />
                                    Reject
                                </Button>
                            </template>
                        </td>
                    </tr>
                </tbody>
            </table>
        </Card>
    </div>

    <Dialog
        :open="viewing !== null"
        @update:open="(open) => !open && (viewing = null)"
    >
        <DialogContent v-if="viewing" class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>
                    {{ viewing.employee_name ?? 'Account removed' }}
                </DialogTitle>
                <DialogDescription>
                    Submitted {{ viewing.submitted_at }} ·
                    {{ viewing.status_label }}
                </DialogDescription>
            </DialogHeader>

            <dl class="grid gap-4 text-sm">
                <div>
                    <dt class="text-xs text-muted-foreground">Requested</dt>
                    <dd>
                        <ul class="mt-1 list-inside list-disc">
                            <li v-for="item in viewing.items" :key="item">
                                {{ item }}
                            </li>
                        </ul>
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-muted-foreground">Their note</dt>
                    <dd class="mt-1 whitespace-pre-line">
                        {{ viewing.note || '—' }}
                    </dd>
                </div>
                <div v-if="viewing.endorsed_by">
                    <dt class="text-xs text-muted-foreground">
                        Endorsed by {{ viewing.endorsed_by }}
                    </dt>
                    <dd class="mt-1 whitespace-pre-line">
                        {{ viewing.endorsement_note || '—' }}
                    </dd>
                </div>
                <div v-if="viewing.decision_reason">
                    <dt class="text-xs text-muted-foreground">
                        Reason for rejection
                    </dt>
                    <dd class="mt-1 whitespace-pre-line text-rose-600">
                        {{ viewing.decision_reason }}
                    </dd>
                </div>
            </dl>

            <DialogFooter v-if="viewing.awaiting_me">
                <Button
                    type="button"
                    variant="outline"
                    @click="open(viewing, 'reject')"
                >
                    <X class="mr-1 size-4" />
                    Reject
                </Button>
                <Button type="button" @click="open(viewing, 'endorse')">
                    <Check class="mr-1 size-4" />
                    Endorse
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>

    <Dialog
        :open="deciding !== null"
        @update:open="(open) => !open && closeDialog()"
    >
        <DialogContent>
            <form class="grid gap-4" @submit.prevent="submit">
                <DialogHeader>
                    <DialogTitle>
                        {{
                            decision === 'endorse'
                                ? 'Endorse this request?'
                                : 'Reject this request?'
                        }}
                    </DialogTitle>
                    <DialogDescription>
                        <template v-if="decision === 'endorse'">
                            Say why
                            {{ deciding?.employee_name ?? 'this staff member' }}
                            needs this. Inventory reads your comment before
                            deciding what to issue.
                        </template>
                        <template v-else>
                            {{ deciding?.employee_name ?? 'This staff member' }}
                            will see your reason. A rejected request does not go
                            to Inventory.
                        </template>
                    </DialogDescription>
                </DialogHeader>

                <div v-if="decision === 'endorse'" class="grid gap-2">
                    <Label for="endorsement_note">Comment</Label>
                    <Textarea
                        id="endorsement_note"
                        v-model="endorseForm.endorsement_note"
                        rows="3"
                    />
                    <InputError
                        :message="endorseForm.errors.endorsement_note"
                    />
                </div>
                <div v-else class="grid gap-2">
                    <Label for="decision_reason">Reason</Label>
                    <Textarea
                        id="decision_reason"
                        v-model="rejectForm.decision_reason"
                        rows="3"
                    />
                    <InputError :message="rejectForm.errors.decision_reason" />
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
                        :disabled="
                            endorseForm.processing || rejectForm.processing
                        "
                    >
                        {{
                            decision === 'endorse'
                                ? 'Endorse to Inventory'
                                : 'Reject request'
                        }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
