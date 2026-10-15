<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    CheckCircle2,
    Laptop,
    MessageSquare,
    Plus,
    Trash2,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import {
    cancel as cancelRequest,
    store as storeRequest,
} from '@/actions/App/Http/Controllers/AssetRequestController';
import { acknowledge } from '@/actions/App/Http/Controllers/MyAssetsController';
import AssetRequestThread from '@/components/AssetRequestThread.vue';
import type { ThreadEntry } from '@/components/AssetRequestThread.vue';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import SignaturePad from '@/components/SignaturePad.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { dashboard, myAssets } from '@/routes';

type Item = {
    id: number;
    asset_name: string | null;
    serial_number: string | null;
    condition_on_issuance: string | null;
    returned_at: string | null;
};

type Account = {
    id: number;
    system_label: string;
    username_or_email: string;
    date_revoked: string | null;
};

type Issuance = {
    id: number;
    issued_date: string;
    status: string;
    status_label: string;
    needs_acknowledgment: boolean;
    issued_by: string | null;
    employee_signed_at: string | null;
    items: Item[];
    accounts: Account[];
};

type Option = { value: string; label: string };
type RequestLine = {
    kind: 'asset' | 'account';
    asset_type: string;
    account_system: string;
};
type AssetRequestRow = {
    id: number;
    status: string;
    status_label: string;
    note: string | null;
    decision_reason: string | null;
    submitted_at: string;
    can_cancel: boolean;
    items: { label: string | null }[];
    thread: ThreadEntry[];
    can_comment: boolean;
};

const props = defineProps<{
    issuances: Issuance[];
    requests: AssetRequestRow[];
    assetTypes: Option[];
    accountSystems: Option[];
}>();

const signingId = ref<number | null>(null);

const form = useForm<{ signature: string | null }>({ signature: null });

const startSigning = (issuance: Issuance) => {
    signingId.value = issuance.id;
    form.reset();
    form.clearErrors();
};

const submit = (issuance: Issuance) => {
    form.post(acknowledge.url(issuance.id), {
        preserveScroll: true,
        onSuccess: () => {
            signingId.value = null;
        },
    });
};

const statusClasses: Record<string, string> = {
    draft: 'bg-muted text-muted-foreground',
    pending: 'bg-amber-500/10 text-amber-600',
    acknowledged: 'bg-emerald-500/10 text-emerald-600',
    returned: 'bg-sky-500/10 text-sky-600',
};

const requestDialogOpen = ref(false);
const requestForm = useForm<{ note: string; items: RequestLine[] }>({
    note: '',
    items: [{ kind: 'asset', asset_type: '', account_system: '' }],
});

const addLine = () =>
    requestForm.items.push({
        kind: 'asset',
        asset_type: '',
        account_system: '',
    });
const removeLine = (i: number) => requestForm.items.splice(i, 1);

const closeRequestDialog = () => {
    requestDialogOpen.value = false;
    requestForm.reset();
    requestForm.clearErrors();
};

const submitRequest = () => {
    requestForm
        .transform((data) => ({
            note: data.note,
            items: data.items.map((line) => ({
                kind: line.kind,
                asset_type: line.kind === 'asset' ? line.asset_type : null,
                account_system:
                    line.kind === 'account' ? line.account_system : null,
            })),
        }))
        .post(storeRequest.url(), {
            preserveScroll: true,
            onSuccess: () => {
                requestDialogOpen.value = false;
                requestForm.reset();
            },
        });
};

const cancelRow = (row: AssetRequestRow) => {
    router.post(cancelRequest.url(row.id), {}, { preserveScroll: true });
};

/** The request whose comments are open; read from props so a post shows at once. */
const discussingId = ref<number | null>(null);
const discussing = computed(
    () => props.requests.find((row) => row.id === discussingId.value) ?? null,
);

const requestStatusClasses: Record<string, string> = {
    pending: 'bg-amber-500/10 text-amber-600',
    approved: 'bg-sky-500/10 text-sky-600',
    rejected: 'bg-rose-500/10 text-rose-600',
    cancelled: 'bg-muted text-muted-foreground',
    fulfilled: 'bg-emerald-500/10 text-emerald-600',
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Assets', href: myAssets() },
        ],
    },
});
</script>

<template>
    <Head title="Assets" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Assets"
            description="Company equipment and accounts assigned to you."
        >
            <template #actions>
                <Button
                    type="button"
                    variant="secondary"
                    @click="requestDialogOpen = true"
                >
                    <Plus class="h-4 w-4" />
                    Request equipment or access
                </Button>
            </template>
        </PageHeader>

        <div
            v-if="issuances.length === 0"
            class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-sidebar-border/70 bg-card py-20 text-center dark:border-sidebar-border"
        >
            <div
                class="grid h-12 w-12 place-items-center rounded-full bg-primary/10 text-primary"
            >
                <Laptop class="h-5 w-5" />
            </div>
            <p class="text-sm font-medium">
                Nothing has been assigned to you yet.
            </p>
        </div>

        <div
            v-for="issuance in issuances"
            :key="issuance.id"
            class="overflow-hidden rounded-xl border border-sidebar-border/70 bg-card dark:border-sidebar-border"
            :class="
                issuance.needs_acknowledgment ? 'ring-1 ring-amber-500/40' : ''
            "
        >
            <div
                class="flex flex-wrap items-center justify-between gap-2 border-b border-sidebar-border/60 px-5 py-3"
            >
                <div>
                    <p class="text-sm font-semibold">
                        Issued {{ issuance.issued_date }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        by {{ issuance.issued_by ?? '—' }}
                    </p>
                </div>
                <span
                    :class="[
                        'rounded-full px-2.5 py-1 text-xs font-medium',
                        statusClasses[issuance.status] ??
                            'bg-muted text-muted-foreground',
                    ]"
                >
                    {{ issuance.status_label }}
                </span>
            </div>

            <div class="grid gap-5 p-5 sm:grid-cols-2">
                <div>
                    <h3
                        class="mb-2 text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                    >
                        Equipment
                    </h3>
                    <ul class="space-y-2 text-sm">
                        <li
                            v-for="item in issuance.items"
                            :key="item.id"
                            class="flex items-start justify-between gap-3"
                        >
                            <span>
                                {{ item.asset_name }}
                                <span class="text-xs text-muted-foreground">
                                    ·
                                    {{ item.serial_number ?? 'No serial' }}
                                </span>
                            </span>
                            <span
                                v-if="item.returned_at"
                                class="text-xs whitespace-nowrap text-sky-600"
                            >
                                Returned {{ item.returned_at }}
                            </span>
                        </li>
                        <li
                            v-if="issuance.items.length === 0"
                            class="text-xs text-muted-foreground"
                        >
                            None
                        </li>
                    </ul>
                </div>

                <div>
                    <h3
                        class="mb-2 text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                    >
                        Accounts
                    </h3>
                    <ul class="space-y-2 text-sm">
                        <li
                            v-for="account in issuance.accounts"
                            :key="account.id"
                            class="flex items-start justify-between gap-3"
                        >
                            <span>
                                {{ account.system_label }}
                                <span class="text-xs text-muted-foreground">
                                    · {{ account.username_or_email }}
                                </span>
                            </span>
                            <span
                                v-if="account.date_revoked"
                                class="text-xs whitespace-nowrap text-muted-foreground"
                            >
                                Revoked
                            </span>
                        </li>
                        <li
                            v-if="issuance.accounts.length === 0"
                            class="text-xs text-muted-foreground"
                        >
                            None
                        </li>
                    </ul>
                </div>
            </div>

            <div
                v-if="issuance.needs_acknowledgment"
                class="border-t border-sidebar-border/60 bg-amber-500/5 px-5 py-4"
            >
                <p class="mb-3 text-sm font-medium">
                    Please review and sign to acknowledge receipt of the items
                    above.
                </p>

                <div v-if="signingId === issuance.id" class="space-y-3">
                    <SignaturePad
                        v-model="form.signature"
                        label="Your signature"
                    />
                    <InputError :message="form.errors.signature" />
                    <div class="flex gap-2">
                        <Button
                            type="button"
                            :disabled="form.processing || !form.signature"
                            @click="submit(issuance)"
                        >
                            {{
                                form.processing ? 'Submitting…' : 'Acknowledge'
                            }}
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            @click="signingId = null"
                        >
                            Cancel
                        </Button>
                    </div>
                </div>

                <Button v-else type="button" @click="startSigning(issuance)">
                    <CheckCircle2 class="h-4 w-4" />
                    Review &amp; sign
                </Button>
            </div>

            <div
                v-else-if="issuance.employee_signed_at"
                class="flex items-center gap-2 border-t border-sidebar-border/60 px-5 py-3 text-xs text-emerald-600"
            >
                <CheckCircle2 class="h-4 w-4" />
                Acknowledged on {{ issuance.employee_signed_at }}
            </div>
        </div>

        <section class="space-y-3">
            <h2 class="text-sm font-semibold">My Requests</h2>

            <div
                v-if="requests.length === 0"
                class="rounded-xl border border-dashed border-sidebar-border/70 bg-card px-5 py-10 text-center text-sm text-muted-foreground dark:border-sidebar-border"
            >
                You haven't submitted any requests yet.
            </div>

            <div
                v-for="row in requests"
                :key="row.id"
                class="overflow-hidden rounded-xl border border-sidebar-border/70 bg-card dark:border-sidebar-border"
            >
                <div
                    class="flex flex-wrap items-center justify-between gap-2 border-b border-sidebar-border/60 px-5 py-3"
                >
                    <div>
                        <p class="text-sm font-semibold">
                            Submitted {{ row.submitted_at }}
                        </p>
                        <p
                            v-if="row.note"
                            class="text-xs text-muted-foreground"
                        >
                            {{ row.note }}
                        </p>
                    </div>
                    <span
                        :class="[
                            'rounded-full px-2.5 py-1 text-xs font-medium',
                            requestStatusClasses[row.status] ??
                                'bg-muted text-muted-foreground',
                        ]"
                    >
                        {{ row.status_label }}
                    </span>
                </div>

                <div class="space-y-3 p-5">
                    <ul class="space-y-1 text-sm">
                        <li v-for="(item, index) in row.items" :key="index">
                            {{ item.label ?? 'Unspecified' }}
                        </li>
                    </ul>

                    <p v-if="row.decision_reason" class="text-xs text-rose-600">
                        {{ row.decision_reason }}
                    </p>

                    <div class="flex flex-wrap gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="discussingId = row.id"
                        >
                            <MessageSquare class="size-4" />
                            Comments
                            <span
                                v-if="row.thread.length"
                                class="text-muted-foreground"
                            >
                                ({{ row.thread.length }})
                            </span>
                        </Button>
                        <Button
                            v-if="row.can_cancel"
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="cancelRow(row)"
                        >
                            Cancel request
                        </Button>
                    </div>
                </div>
            </div>
        </section>

        <Dialog
            :open="requestDialogOpen"
            @update:open="
                (v) => (v ? (requestDialogOpen = true) : closeRequestDialog())
            "
        >
            <DialogContent class="sm:max-w-lg">
                <form class="space-y-5" @submit.prevent="submitRequest">
                    <DialogHeader>
                        <DialogTitle>Request equipment or access</DialogTitle>
                        <DialogDescription>
                            Ask for equipment or an account. Your supervisor
                            endorses it first, then Inventory reviews it before
                            it's fulfilled.
                        </DialogDescription>
                    </DialogHeader>

                    <div class="space-y-4">
                        <div
                            v-for="(line, index) in requestForm.items"
                            :key="index"
                            class="grid items-end gap-3 sm:grid-cols-[1fr_1fr_auto]"
                        >
                            <div>
                                <label class="text-xs font-medium">Type</label>
                                <Select v-model="line.kind">
                                    <SelectTrigger class="mt-1.5 w-full">
                                        <SelectValue placeholder="Select" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="asset">
                                            Equipment
                                        </SelectItem>
                                        <SelectItem value="account">
                                            Account
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>

                            <div v-if="line.kind === 'asset'">
                                <label class="text-xs font-medium">
                                    Equipment type
                                </label>
                                <Select v-model="line.asset_type">
                                    <SelectTrigger class="mt-1.5 w-full">
                                        <SelectValue placeholder="Select" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem
                                            v-for="option in assetTypes"
                                            :key="option.value"
                                            :value="option.value"
                                        >
                                            {{ option.label }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                                <InputError
                                    class="mt-1.5"
                                    :message="
                                        requestForm.errors[
                                            `items.${index}.asset_type`
                                        ]
                                    "
                                />
                            </div>

                            <div v-else>
                                <label class="text-xs font-medium">
                                    Account system
                                </label>
                                <Select v-model="line.account_system">
                                    <SelectTrigger class="mt-1.5 w-full">
                                        <SelectValue placeholder="Select" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem
                                            v-for="option in accountSystems"
                                            :key="option.value"
                                            :value="option.value"
                                        >
                                            {{ option.label }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                                <InputError
                                    class="mt-1.5"
                                    :message="
                                        requestForm.errors[
                                            `items.${index}.account_system`
                                        ]
                                    "
                                />
                            </div>

                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                :disabled="requestForm.items.length === 1"
                                @click="removeLine(index)"
                            >
                                <Trash2 class="h-4 w-4" />
                            </Button>
                        </div>

                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="addLine"
                        >
                            <Plus class="h-4 w-4" />
                            Add line
                        </Button>
                        <InputError :message="requestForm.errors.items" />
                    </div>

                    <div>
                        <label class="text-sm font-medium" for="request-note">
                            Note
                        </label>
                        <textarea
                            id="request-note"
                            v-model="requestForm.note"
                            rows="3"
                            class="mt-2 flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                        ></textarea>
                        <InputError
                            class="mt-2"
                            :message="requestForm.errors.note"
                        />
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="closeRequestDialog"
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            :disabled="requestForm.processing"
                        >
                            {{
                                requestForm.processing
                                    ? 'Submitting…'
                                    : 'Submit request'
                            }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <Dialog
            :open="discussing !== null"
            @update:open="(open) => !open && (discussingId = null)"
        >
            <DialogContent v-if="discussing" class="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>Comments</DialogTitle>
                    <DialogDescription>
                        {{
                            discussing.items
                                .map((item) => item.label)
                                .filter(Boolean)
                                .join(', ')
                        }}
                        · {{ discussing.status_label }}
                    </DialogDescription>
                </DialogHeader>
                <AssetRequestThread
                    :request-id="discussing.id"
                    :entries="discussing.thread"
                    :can-comment="discussing.can_comment"
                />
            </DialogContent>
        </Dialog>
    </div>
</template>
