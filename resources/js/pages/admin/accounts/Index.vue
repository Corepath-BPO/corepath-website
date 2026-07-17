<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { KeyRound, Plus, Ban } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import {
    revoke,
    store,
} from '@/actions/App/Http/Controllers/Admin/AccountController';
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
import * as adminAccounts from '@/routes/admin/accounts';

const { confirm } = useConfirm();

type Option = { value: string; label: string };
type EmployeeOption = { id: number; name: string };

type Account = {
    id: number;
    employee_name: string | null;
    system_label: string;
    label: string | null;
    username_or_email: string;
    date_granted: string;
    date_revoked: string | null;
};

const props = defineProps<{
    accounts: Account[];
    employees: EmployeeOption[];
    accountSystems: Option[];
}>();

const search = ref('');
const statusFilter = ref('all');

const filtered = computed(() => {
    const term = search.value.trim().toLowerCase();

    return props.accounts.filter((account) => {
        if (statusFilter.value === 'active' && account.date_revoked) {
            return false;
        }

        if (statusFilter.value === 'revoked' && !account.date_revoked) {
            return false;
        }

        if (term === '') {
            return true;
        }

        return [
            account.employee_name,
            account.username_or_email,
            account.system_label,
        ]
            .filter(Boolean)
            .some((value) => value!.toLowerCase().includes(term));
    });
});

const dialogOpen = ref(false);
const today = new Date().toISOString().slice(0, 10);

const form = useForm({
    employee_id: '',
    system: '',
    label: '',
    username_or_email: '',
    date_granted: today,
    notes: '',
});

const openCreate = () => {
    form.reset();
    form.date_granted = today;
    dialogOpen.value = true;
};

const submit = () => {
    form.post(store.url(), {
        preserveScroll: true,
        onSuccess: () => {
            dialogOpen.value = false;
        },
    });
};

const revokeAccount = async (account: Account) => {
    const ok = await confirm({
        title: 'Revoke account?',
        message: `Revoke ${account.system_label} (${account.username_or_email})?`,
        confirmLabel: 'Revoke',
    });

    if (!ok) {
        return;
    }

    router.post(revoke.url(account.id), {}, { preserveScroll: true });
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Accounts', href: adminAccounts.index() },
        ],
    },
});
</script>

<template>
    <Head title="Accounts" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Accounts"
            description="Digital accounts granted to employees."
        >
            <template #actions>
                <Button type="button" variant="secondary" @click="openCreate">
                    <Plus class="h-4 w-4" />
                    Add Account
                </Button>
            </template>
        </PageHeader>

        <div
            v-if="accounts.length === 0"
            class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-sidebar-border/70 bg-card py-20 text-center dark:border-sidebar-border"
        >
            <div
                class="grid h-12 w-12 place-items-center rounded-full bg-primary/10 text-primary"
            >
                <KeyRound class="h-5 w-5" />
            </div>
            <p class="text-sm font-medium">No accounts yet</p>
            <Button type="button" class="mt-2" @click="openCreate">
                <Plus class="h-4 w-4" />
                Add Account
            </Button>
        </div>

        <template v-else>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <Input
                    v-model="search"
                    placeholder="Search by employee, system or username…"
                    class="sm:max-w-xs"
                />
                <Select v-model="statusFilter">
                    <SelectTrigger class="sm:w-44">
                        <SelectValue placeholder="All" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">All</SelectItem>
                        <SelectItem value="active">Active</SelectItem>
                        <SelectItem value="revoked">Revoked</SelectItem>
                    </SelectContent>
                </Select>
            </div>

            <div
                class="overflow-x-auto rounded-xl border border-sidebar-border/70 bg-card dark:border-sidebar-border"
            >
                <table class="w-full text-sm">
                    <thead
                        class="border-b border-sidebar-border/60 bg-muted/30"
                    >
                        <tr class="text-xs text-muted-foreground">
                            <th class="px-5 py-3 text-left font-semibold">
                                Employee
                            </th>
                            <th class="px-5 py-3 text-left font-semibold">
                                System
                            </th>
                            <th class="px-5 py-3 text-left font-semibold">
                                Username / Email
                            </th>
                            <th class="px-5 py-3 text-left font-semibold">
                                Granted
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
                            v-for="account in filtered"
                            :key="account.id"
                            class="hover:bg-muted/20"
                        >
                            <td class="px-5 py-3 font-medium">
                                {{ account.employee_name ?? '—' }}
                            </td>
                            <td class="px-5 py-3">
                                {{ account.system_label }}
                                <span
                                    v-if="account.label"
                                    class="text-muted-foreground"
                                >
                                    · {{ account.label }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-muted-foreground">
                                {{ account.username_or_email }}
                            </td>
                            <td class="px-5 py-3 text-muted-foreground">
                                {{ account.date_granted }}
                            </td>
                            <td class="px-5 py-3">
                                <span
                                    v-if="account.date_revoked"
                                    class="rounded-full bg-muted px-2.5 py-1 text-xs font-medium text-muted-foreground"
                                >
                                    Revoked {{ account.date_revoked }}
                                </span>
                                <span
                                    v-else
                                    class="rounded-full bg-emerald-500/10 px-2.5 py-1 text-xs font-medium text-emerald-600"
                                >
                                    Active
                                </span>
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex justify-end">
                                    <Button
                                        v-if="!account.date_revoked"
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        @click="revokeAccount(account)"
                                    >
                                        <Ban class="h-4 w-4" />
                                        Revoke
                                    </Button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="filtered.length === 0">
                            <td
                                colspan="6"
                                class="px-5 py-10 text-center text-sm text-muted-foreground"
                            >
                                No accounts match your filters.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </template>

        <Dialog :open="dialogOpen" @update:open="(v) => (dialogOpen = v)">
            <DialogContent class="sm:max-w-lg">
                <form class="space-y-5" @submit.prevent="submit">
                    <DialogHeader>
                        <DialogTitle>Add Account</DialogTitle>
                        <DialogDescription>
                            Grant a standalone account to an employee.
                        </DialogDescription>
                    </DialogHeader>

                    <div>
                        <label class="text-sm font-medium" for="employee">
                            Employee
                        </label>
                        <Select v-model="form.employee_id">
                            <SelectTrigger id="employee" class="mt-2 w-full">
                                <SelectValue placeholder="Select employee" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="employee in employees"
                                    :key="employee.id"
                                    :value="String(employee.id)"
                                >
                                    {{ employee.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError
                            class="mt-2"
                            :message="form.errors.employee_id"
                        />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="text-sm font-medium" for="system">
                                System
                            </label>
                            <Select v-model="form.system">
                                <SelectTrigger id="system" class="mt-2 w-full">
                                    <SelectValue placeholder="Select system" />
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
                                class="mt-2"
                                :message="form.errors.system"
                            />
                        </div>

                        <div>
                            <label class="text-sm font-medium" for="granted">
                                Date granted
                            </label>
                            <Input
                                id="granted"
                                v-model="form.date_granted"
                                type="date"
                                class="mt-2"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="text-sm font-medium" for="username">
                            Username / Email
                        </label>
                        <Input
                            id="username"
                            v-model="form.username_or_email"
                            class="mt-2"
                        />
                        <InputError
                            class="mt-2"
                            :message="form.errors.username_or_email"
                        />
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="dialogOpen = false"
                        >
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="form.processing">
                            {{ form.processing ? 'Saving…' : 'Add' }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
