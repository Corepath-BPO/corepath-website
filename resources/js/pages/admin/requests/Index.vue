<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Check, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import {
    approve,
    reject,
} from '@/actions/App/Http/Controllers/Admin/AssetRequestController';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import StaffAvatar from '@/components/StaffAvatar.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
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
import { dashboard } from '@/routes';
import * as adminRequests from '@/routes/admin/requests';

type AssetRequestRow = {
    id: number;
    employee_name: string | null;
    employee_photo: string | null;
    summary: string;
    note: string | null;
    submitted_at: string;
    status: string;
    status_label: string;
    awaiting_supervisor: boolean;
    supervisor_name: string | null;
    endorsed_by: string | null;
    endorsement_note: string | null;
    can_decide: boolean;
};

const props = defineProps<{ requests: AssetRequestRow[] }>();

const search = ref('');
const statusFilter = ref('all');
/** The request open in the details modal. */
const viewing = ref<AssetRequestRow | null>(null);
const rejectingId = ref<number | null>(null);
const rejectForm = useForm({ decision_reason: '' });

/** Badge variant per status, replacing hand-rolled pill classes. */
const statusVariant = (
    status: string,
): 'default' | 'secondary' | 'destructive' | 'outline' =>
    ({
        pending: 'secondary',
        approved: 'default',
        rejected: 'destructive',
        fulfilled: 'default',
        cancelled: 'outline',
    })[status] as 'default' | 'secondary' | 'destructive' | 'outline';

const filtered = computed(() => {
    const term = search.value.trim().toLowerCase();

    return props.requests.filter((request) => {
        if (
            statusFilter.value !== 'all' &&
            request.status !== statusFilter.value
        ) {
            return false;
        }

        return (
            term === '' ||
            `${request.employee_name ?? ''} ${request.summary}`
                .toLowerCase()
                .includes(term)
        );
    });
});

const approveRequest = (request: AssetRequestRow) => {
    router.post(approve.url(request.id));
};

const closeRejectDialog = () => {
    rejectingId.value = null;
    rejectForm.reset();
    rejectForm.clearErrors();
};

const submitRejection = () => {
    if (rejectingId.value === null) {
        return;
    }

    rejectForm.post(reject.url(rejectingId.value), {
        onSuccess: closeRejectDialog,
    });
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Requests', href: adminRequests.index() },
        ],
    },
});
</script>

<template>
    <Head title="Asset Requests" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Asset Requests"
            description="Review equipment and account-access requests from staff. Requests reach you once the employee's supervisor has endorsed them."
        />

        <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
            <Input
                v-model="search"
                placeholder="Search requests…"
                class="sm:max-w-xs"
            />
            <Select v-model="statusFilter">
                <SelectTrigger class="sm:w-52"
                    ><SelectValue placeholder="All statuses"
                /></SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All statuses</SelectItem>
                    <SelectItem
                        v-for="status in [
                            'pending',
                            'approved',
                            'rejected',
                            'fulfilled',
                            'cancelled',
                        ]"
                        :key="status"
                        :value="status"
                    >
                        {{ status.charAt(0).toUpperCase() + status.slice(1) }}
                    </SelectItem>
                </SelectContent>
            </Select>
        </div>

        <div
            class="overflow-x-auto rounded-xl border border-sidebar-border/70 bg-card dark:border-sidebar-border"
        >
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
                        v-for="request in filtered"
                        :key="request.id"
                        class="cursor-pointer hover:bg-muted/20"
                        @click="viewing = request"
                    >
                        <td class="px-5 py-3 font-medium">
                            <span class="flex items-center gap-2.5">
                                <StaffAvatar
                                    :name="request.employee_name"
                                    :photo="request.employee_photo"
                                    size="size-8"
                                />
                                <span class="truncate">{{
                                    request.employee_name ?? '—'
                                }}</span>
                            </span>
                        </td>
                        <td class="px-5 py-3">
                            <p>{{ request.summary || '—' }}</p>
                        </td>
                        <td class="px-5 py-3 text-muted-foreground">
                            {{ request.submitted_at }}
                        </td>
                        <td class="px-5 py-3">
                            <Badge
                                v-if="request.awaiting_supervisor"
                                variant="outline"
                            >
                                Awaiting supervisor
                            </Badge>
                            <Badge
                                v-else
                                :variant="statusVariant(request.status)"
                            >
                                {{ request.status_label }}
                            </Badge>
                            <p
                                v-if="request.awaiting_supervisor"
                                class="mt-1 text-xs text-muted-foreground"
                            >
                                With {{ request.supervisor_name }}
                            </p>
                            <p
                                v-else-if="request.endorsed_by"
                                class="mt-1 text-xs text-muted-foreground"
                            >
                                Endorsed by {{ request.endorsed_by }}
                            </p>
                        </td>
                        <td class="px-5 py-3" @click.stop>
                            <div
                                v-if="request.can_decide"
                                class="flex justify-end gap-2"
                            >
                                <Button
                                    size="sm"
                                    @click="approveRequest(request)"
                                    ><Check class="h-4 w-4" />Approve</Button
                                ><Button
                                    size="sm"
                                    variant="outline"
                                    @click="rejectingId = request.id"
                                    ><X class="h-4 w-4" />Reject</Button
                                >
                            </div>
                        </td>
                    </tr>
                    <tr v-if="filtered.length === 0">
                        <td
                            colspan="5"
                            class="px-5 py-10 text-center text-sm text-muted-foreground"
                        >
                            No requests match your filters.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Dialog
            :open="viewing !== null"
            @update:open="(open) => !open && (viewing = null)"
        >
            <DialogContent v-if="viewing" class="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>
                        {{ viewing.employee_name ?? '—' }}
                    </DialogTitle>
                    <DialogDescription>
                        Submitted {{ viewing.submitted_at }} ·
                        {{
                            viewing.awaiting_supervisor
                                ? `Awaiting ${viewing.supervisor_name}`
                                : viewing.status_label
                        }}
                    </DialogDescription>
                </DialogHeader>

                <dl class="grid gap-4 text-sm">
                    <div>
                        <dt class="text-xs text-muted-foreground">Requested</dt>
                        <dd class="mt-1">{{ viewing.summary || '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">
                            Requester's note
                        </dt>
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
                </dl>

                <DialogFooter v-if="viewing.can_decide">
                    <Button
                        type="button"
                        variant="outline"
                        @click="
                            rejectingId = viewing.id;
                            viewing = null;
                        "
                        ><X class="h-4 w-4" />Reject</Button
                    >
                    <Button type="button" @click="approveRequest(viewing)"
                        ><Check class="h-4 w-4" />Approve</Button
                    >
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <Dialog
            :open="rejectingId !== null"
            @update:open="(open) => !open && closeRejectDialog()"
        >
            <DialogContent class="sm:max-w-lg"
                ><form class="space-y-5" @submit.prevent="submitRejection">
                    <DialogHeader
                        ><DialogTitle>Reject request</DialogTitle
                        ><DialogDescription
                            >Tell the employee why this request cannot be
                            approved.</DialogDescription
                        ></DialogHeader
                    >
                    <div>
                        <label class="text-sm font-medium" for="decision_reason"
                            >Reason</label
                        ><textarea
                            id="decision_reason"
                            v-model="rejectForm.decision_reason"
                            class="mt-2 min-h-28 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50"
                        /><InputError
                            class="mt-2"
                            :message="rejectForm.errors.decision_reason"
                        />
                    </div>
                    <DialogFooter
                        ><Button
                            type="button"
                            variant="outline"
                            @click="closeRejectDialog"
                            >Cancel</Button
                        ><Button type="submit" :disabled="rejectForm.processing"
                            >Reject request</Button
                        ></DialogFooter
                    >
                </form></DialogContent
            >
        </Dialog>
    </div>
</template>
