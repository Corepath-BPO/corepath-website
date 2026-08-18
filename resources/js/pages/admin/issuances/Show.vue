<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { FileDown, Trash2, Undo2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import {
    destroy,
    returnItem,
} from '@/actions/App/Http/Controllers/Admin/IssuanceController';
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
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useConfirm } from '@/composables/useConfirm';
import { dashboard } from '@/routes';
import * as adminIssuances from '@/routes/admin/issuances';

const { confirm } = useConfirm();

type Option = { value: string; label: string };

type Item = {
    id: number;
    asset_name: string | null;
    asset_tag: string | null;
    serial_number: string | null;
    condition_on_issuance: string | null;
    returned_at: string | null;
    condition_on_return: string | null;
    return_notes: string | null;
};

type Account = {
    id: number;
    system_label: string;
    label: string | null;
    username_or_email: string;
    date_granted: string;
    date_revoked: string | null;
};

type Issuance = {
    id: number;
    employee_name: string | null;
    position: string | null;
    department: string | null;
    supervisor_name: string | null;
    issued_by: string | null;
    issued_date: string;
    status: string;
    status_label: string;
    notes: string | null;
    employee_signed_at: string | null;
    issuer_signed_at: string | null;
    items: Item[];
    accounts: Account[];
};

const props = defineProps<{ issuance: Issuance; conditions: Option[] }>();

const statusClasses: Record<string, string> = {
    draft: 'bg-muted text-muted-foreground',
    pending: 'bg-amber-500/10 text-amber-600',
    acknowledged: 'bg-emerald-500/10 text-emerald-600',
    returned: 'bg-sky-500/10 text-sky-600',
};

const today = new Date().toISOString().slice(0, 10);

const returnDialogOpen = ref(false);
const activeItem = ref<Item | null>(null);

const returnForm = useForm({
    returned_at: today,
    condition_on_return: '',
    return_notes: '',
});

const openReturn = (item: Item) => {
    activeItem.value = item;
    returnForm.reset();
    returnForm.returned_at = today;
    returnDialogOpen.value = true;
};

const submitReturn = () => {
    if (!activeItem.value) {
        return;
    }

    returnForm.post(
        returnItem.url({
            issuance: props.issuance.id,
            item: activeItem.value.id,
        }),
        {
            preserveScroll: true,
            onSuccess: () => {
                returnDialogOpen.value = false;
                activeItem.value = null;
            },
        },
    );
};

// An acknowledged issuance carries the employee's signature, so the warning
// spells that out rather than blocking the delete.
const isSigned = computed(
    () =>
        props.issuance.status === 'acknowledged' ||
        props.issuance.status === 'returned',
);

const remove = async () => {
    const ok = await confirm({
        title: 'Delete issuance?',
        message: isSigned.value
            ? `This issuance was signed by ${props.issuance.employee_name ?? 'the employee'}. Deleting it destroys the signed agreement and its signatures for good. Its assets return to the available pool and any accounts granted with it are removed.`
            : `Delete the issuance for ${props.issuance.employee_name ?? 'this employee'}? Its assets return to the available pool and any accounts granted with it are removed.`,
        confirmLabel: 'Delete',
    });

    if (!ok) {
        return;
    }

    router.delete(destroy.url(props.issuance.id));
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Issuances', href: adminIssuances.index() },
            { title: 'Detail', href: adminIssuances.index() },
        ],
    },
});
</script>

<template>
    <Head :title="`Issuance · ${issuance.employee_name ?? ''}`" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            :title="issuance.employee_name ?? 'Issuance'"
            :description="`Issued ${issuance.issued_date}`"
        >
            <template #actions>
                <span
                    :class="[
                        'rounded-full px-3 py-1 text-xs font-medium',
                        statusClasses[issuance.status] ??
                            'bg-muted text-muted-foreground',
                    ]"
                >
                    {{ issuance.status_label }}
                </span>
                <Button as-child variant="outline">
                    <a
                        :href="adminIssuances.agreement(issuance.id).url"
                        target="_blank"
                    >
                        <FileDown class="h-4 w-4" />
                        Agreement PDF
                    </a>
                </Button>
                <Button type="button" variant="destructive" @click="remove">
                    <Trash2 class="h-4 w-4" />
                    Delete
                </Button>
            </template>
        </PageHeader>

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <section
                    class="rounded-xl border border-sidebar-border/70 bg-card dark:border-sidebar-border"
                >
                    <div class="border-b border-sidebar-border/60 px-5 py-3">
                        <h2 class="text-sm font-semibold">Assigned assets</h2>
                    </div>
                    <table class="w-full text-sm">
                        <tbody class="divide-y divide-sidebar-border/60">
                            <tr v-for="item in issuance.items" :key="item.id">
                                <td class="px-5 py-3">
                                    <p class="font-medium">
                                        {{ item.asset_name }}
                                    </p>
                                    <p class="text-xs text-muted-foreground">
                                        {{ item.serial_number ?? '—' }}
                                        <span v-if="item.asset_tag">
                                            · {{ item.asset_tag }}
                                        </span>
                                        · Issued:
                                        {{ item.condition_on_issuance }}
                                    </p>
                                    <p
                                        v-if="item.returned_at"
                                        class="mt-1 text-xs text-sky-600"
                                    >
                                        Returned {{ item.returned_at }} ·
                                        {{ item.condition_on_return }}
                                    </p>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <Button
                                        v-if="!item.returned_at"
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        @click="openReturn(item)"
                                    >
                                        <Undo2 class="h-4 w-4" />
                                        Return
                                    </Button>
                                    <span
                                        v-else
                                        class="text-xs text-muted-foreground"
                                    >
                                        Returned
                                    </span>
                                </td>
                            </tr>
                            <tr v-if="issuance.items.length === 0">
                                <td
                                    class="px-5 py-8 text-center text-sm text-muted-foreground"
                                >
                                    No assets on this issuance.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </section>

                <section
                    class="rounded-xl border border-sidebar-border/70 bg-card dark:border-sidebar-border"
                >
                    <div class="border-b border-sidebar-border/60 px-5 py-3">
                        <h2 class="text-sm font-semibold">Accounts</h2>
                    </div>
                    <table class="w-full text-sm">
                        <tbody class="divide-y divide-sidebar-border/60">
                            <tr
                                v-for="account in issuance.accounts"
                                :key="account.id"
                            >
                                <td class="px-5 py-3">
                                    <p class="font-medium">
                                        {{ account.system_label }}
                                    </p>
                                    <p class="text-xs text-muted-foreground">
                                        {{ account.username_or_email }} ·
                                        Granted {{ account.date_granted }}
                                    </p>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <span
                                        v-if="account.date_revoked"
                                        class="text-xs text-muted-foreground"
                                    >
                                        Revoked {{ account.date_revoked }}
                                    </span>
                                    <span
                                        v-else
                                        class="text-xs text-emerald-600"
                                    >
                                        Active
                                    </span>
                                </td>
                            </tr>
                            <tr v-if="issuance.accounts.length === 0">
                                <td
                                    class="px-5 py-8 text-center text-sm text-muted-foreground"
                                >
                                    No accounts on this issuance.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </section>
            </div>

            <aside class="space-y-6">
                <section
                    class="space-y-3 rounded-xl border border-sidebar-border/70 bg-card p-5 text-sm dark:border-sidebar-border"
                >
                    <h2 class="text-sm font-semibold">Agreement</h2>
                    <dl class="space-y-2 text-muted-foreground">
                        <div class="flex justify-between gap-4">
                            <dt>Position</dt>
                            <dd class="text-right text-foreground">
                                {{ issuance.position ?? '—' }}
                            </dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt>Department</dt>
                            <dd class="text-right text-foreground">
                                {{ issuance.department ?? '—' }}
                            </dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt>Supervisor</dt>
                            <dd class="text-right text-foreground">
                                {{ issuance.supervisor_name ?? '—' }}
                            </dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt>Issued by</dt>
                            <dd class="text-right text-foreground">
                                {{ issuance.issued_by ?? '—' }}
                            </dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt>Issuer signed</dt>
                            <dd class="text-right text-foreground">
                                {{ issuance.issuer_signed_at ?? 'Not signed' }}
                            </dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt>Employee signed</dt>
                            <dd class="text-right text-foreground">
                                {{ issuance.employee_signed_at ?? 'Pending' }}
                            </dd>
                        </div>
                    </dl>
                    <p
                        v-if="issuance.notes"
                        class="border-t border-sidebar-border/60 pt-3 text-foreground"
                    >
                        {{ issuance.notes }}
                    </p>
                </section>
            </aside>
        </div>

        <Dialog
            :open="returnDialogOpen"
            @update:open="(v) => (returnDialogOpen = v)"
        >
            <DialogContent class="sm:max-w-md">
                <form class="space-y-5" @submit.prevent="submitReturn">
                    <DialogHeader>
                        <DialogTitle>Return asset</DialogTitle>
                        <DialogDescription>
                            {{ activeItem?.asset_name }}
                        </DialogDescription>
                    </DialogHeader>

                    <div>
                        <label class="text-sm font-medium" for="returned_at">
                            Return date
                        </label>
                        <Input
                            id="returned_at"
                            v-model="returnForm.returned_at"
                            type="date"
                            class="mt-2"
                        />
                        <InputError
                            class="mt-2"
                            :message="returnForm.errors.returned_at"
                        />
                    </div>

                    <div>
                        <label class="text-sm font-medium" for="condition">
                            Condition on return
                        </label>
                        <Select v-model="returnForm.condition_on_return">
                            <SelectTrigger id="condition" class="mt-2 w-full">
                                <SelectValue placeholder="Select condition" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="option in conditions"
                                    :key="option.value"
                                    :value="option.value"
                                >
                                    {{ option.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError
                            class="mt-2"
                            :message="returnForm.errors.condition_on_return"
                        />
                    </div>

                    <div>
                        <label class="text-sm font-medium" for="return_notes">
                            Notes
                        </label>
                        <textarea
                            id="return_notes"
                            v-model="returnForm.return_notes"
                            rows="2"
                            class="mt-2 flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                        ></textarea>
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="returnDialogOpen = false"
                        >
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="returnForm.processing">
                            {{
                                returnForm.processing
                                    ? 'Saving…'
                                    : 'Confirm return'
                            }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
