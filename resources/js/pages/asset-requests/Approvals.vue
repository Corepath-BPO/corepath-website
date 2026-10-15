<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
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
    decision_reason: string | null;
};

const props = defineProps<{ requests: AssetApprovalRow[] }>();

const rejecting = ref<AssetApprovalRow | null>(null);
const rejectForm = useForm({ decision_reason: '' });

const waiting = computed(() => props.requests.filter((row) => row.awaiting_me));

const endorseRequest = (row: AssetApprovalRow) => {
    router.post(endorse.url(row.id), {}, { preserveScroll: true });
};

const closeRejectDialog = () => {
    rejecting.value = null;
    rejectForm.reset();
    rejectForm.clearErrors();
};

const submitRejection = () => {
    if (!rejecting.value) {
        return;
    }

    rejectForm.post(reject.url(rejecting.value.id), {
        preserveScroll: true,
        onSuccess: closeRejectDialog,
    });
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
                        class="hover:bg-muted/20"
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
                            <p
                                v-if="row.note"
                                class="mt-1 text-xs text-muted-foreground"
                            >
                                {{ row.note }}
                            </p>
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
                            <p
                                v-if="row.decision_reason"
                                class="mt-1 text-xs text-rose-600"
                            >
                                {{ row.decision_reason }}
                            </p>
                        </td>
                        <td class="px-5 py-3 text-right whitespace-nowrap">
                            <template v-if="row.awaiting_me">
                                <Button
                                    type="button"
                                    size="sm"
                                    @click="endorseRequest(row)"
                                >
                                    <Check class="mr-1 size-4" />
                                    Endorse
                                </Button>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    class="ml-2"
                                    @click="rejecting = row"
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
        :open="rejecting !== null"
        @update:open="(open) => !open && closeRejectDialog()"
    >
        <DialogContent>
            <form class="grid gap-4" @submit.prevent="submitRejection">
                <DialogHeader>
                    <DialogTitle>Reject this request?</DialogTitle>
                    <DialogDescription>
                        {{ rejecting?.employee_name ?? 'This staff member' }}
                        will see your reason. A rejected request does not go to
                        Inventory.
                    </DialogDescription>
                </DialogHeader>

                <div class="grid gap-2">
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
                        @click="closeRejectDialog"
                    >
                        Cancel
                    </Button>
                    <Button type="submit" :disabled="rejectForm.processing">
                        Reject request
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
