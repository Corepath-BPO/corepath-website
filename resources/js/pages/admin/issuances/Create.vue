<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Plus, Trash2 } from 'lucide-vue-next';
import { computed } from 'vue';
import { store } from '@/actions/App/Http/Controllers/Admin/IssuanceController';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import SignaturePad from '@/components/SignaturePad.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { dashboard } from '@/routes';
import * as adminIssuances from '@/routes/admin/issuances';

type Option = { value: string; label: string };
type EmployeeOption = { id: number; name: string };
type AvailableAsset = {
    id: number;
    name: string;
    type_label: string;
    asset_tag: string | null;
    serial_number: string | null;
    condition_label: string;
};

const props = defineProps<{
    employees: EmployeeOption[];
    availableAssets: AvailableAsset[];
    accountSystems: Option[];
    fromRequest: {
        id: number;
        employee_id: number;
        hints: string[];
    } | null;
}>();

const today = new Date().toISOString().slice(0, 10);

const form = useForm<{
    employee_id: string;
    issued_date: string;
    supervisor_id: string;
    asset_ids: number[];
    accounts: { system: string; username_or_email: string; label: string }[];
    notes: string;
    issuer_signature: string | null;
    finalize: boolean;
    request_id: number | null;
}>({
    employee_id: props.fromRequest ? String(props.fromRequest.employee_id) : '',
    issued_date: today,
    supervisor_id: 'none',
    asset_ids: [],
    accounts: [],
    notes: '',
    issuer_signature: null,
    finalize: true,
    request_id: props.fromRequest?.id ?? null,
});

const toggleAsset = (id: number) => {
    const index = form.asset_ids.indexOf(id);

    if (index === -1) {
        form.asset_ids.push(id);
    } else {
        form.asset_ids.splice(index, 1);
    }
};

const addAccount = () => {
    form.accounts.push({ system: '', username_or_email: '', label: '' });
};

const removeAccount = (index: number) => {
    form.accounts.splice(index, 1);
};

const selectedCount = computed(() => form.asset_ids.length);

const submit = (finalize: boolean) => {
    form.transform((data) => ({
        ...data,
        finalize,
        supervisor_id:
            data.supervisor_id === 'none' ? null : data.supervisor_id,
    })).post(store.url());
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Issuances', href: adminIssuances.index() },
            { title: 'New', href: adminIssuances.create() },
        ],
    },
});
</script>

<template>
    <Head title="New Issuance" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="New Issuance"
            description="Assign assets and accounts to an employee under an agreement."
        />

        <form class="grid gap-6 lg:grid-cols-3" @submit.prevent="submit(true)">
            <div class="space-y-6 lg:col-span-2">
                <div
                    v-if="fromRequest"
                    class="rounded-lg border border-sky-500/30 bg-sky-500/10 px-4 py-3 text-sm"
                >
                    <span class="font-medium">Requested:</span>
                    {{ fromRequest.hints.join(' · ') }}
                </div>

                <section
                    class="space-y-5 rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
                >
                    <h2 class="text-sm font-semibold">Details</h2>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="text-sm font-medium" for="employee">
                                Employee
                            </label>
                            <Select v-model="form.employee_id">
                                <SelectTrigger
                                    id="employee"
                                    class="mt-2 w-full"
                                >
                                    <SelectValue
                                        placeholder="Select employee"
                                    />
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

                        <div>
                            <label
                                class="text-sm font-medium"
                                for="issued_date"
                            >
                                Issued date
                            </label>
                            <Input
                                id="issued_date"
                                v-model="form.issued_date"
                                type="date"
                                class="mt-2"
                            />
                            <InputError
                                class="mt-2"
                                :message="form.errors.issued_date"
                            />
                        </div>

                        <div class="sm:col-span-2">
                            <label class="text-sm font-medium" for="supervisor">
                                Immediate supervisor
                            </label>
                            <Select v-model="form.supervisor_id">
                                <SelectTrigger
                                    id="supervisor"
                                    class="mt-2 w-full"
                                >
                                    <SelectValue placeholder="— None —" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="none"
                                        >— None —</SelectItem
                                    >
                                    <SelectItem
                                        v-for="employee in employees"
                                        :key="employee.id"
                                        :value="String(employee.id)"
                                    >
                                        {{ employee.name }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                    </div>
                </section>

                <section
                    class="space-y-4 rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
                >
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-semibold">Assets</h2>
                        <span class="text-xs text-muted-foreground">
                            {{ selectedCount }} selected
                        </span>
                    </div>

                    <p
                        v-if="availableAssets.length === 0"
                        class="text-sm text-muted-foreground"
                    >
                        No available assets to issue.
                    </p>

                    <div v-else class="divide-y divide-sidebar-border/60">
                        <label
                            v-for="asset in availableAssets"
                            :key="asset.id"
                            class="flex cursor-pointer items-center gap-3 py-2.5"
                        >
                            <input
                                type="checkbox"
                                class="size-4 rounded border-input"
                                :checked="form.asset_ids.includes(asset.id)"
                                @change="toggleAsset(asset.id)"
                            />
                            <div class="min-w-0">
                                <p class="text-sm font-medium">
                                    {{ asset.name }}
                                    <span class="text-muted-foreground">
                                        · {{ asset.type_label }}
                                    </span>
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    {{ asset.serial_number ?? 'No serial' }}
                                    <span v-if="asset.asset_tag">
                                        · {{ asset.asset_tag }}
                                    </span>
                                    · {{ asset.condition_label }}
                                </p>
                            </div>
                        </label>
                    </div>
                    <InputError :message="form.errors.asset_ids" />
                </section>

                <section
                    class="space-y-4 rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
                >
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-semibold">Accounts</h2>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="addAccount"
                        >
                            <Plus class="h-4 w-4" />
                            Add account
                        </Button>
                    </div>

                    <p
                        v-if="form.accounts.length === 0"
                        class="text-sm text-muted-foreground"
                    >
                        No accounts added.
                    </p>

                    <div
                        v-for="(account, index) in form.accounts"
                        :key="index"
                        class="grid items-end gap-3 sm:grid-cols-[1fr_1fr_auto]"
                    >
                        <div>
                            <label class="text-xs font-medium">System</label>
                            <Select v-model="account.system">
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
                        </div>
                        <div>
                            <label class="text-xs font-medium">
                                Username / email
                            </label>
                            <Input
                                v-model="account.username_or_email"
                                class="mt-1.5"
                            />
                        </div>
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            @click="removeAccount(index)"
                        >
                            <Trash2 class="h-4 w-4" />
                        </Button>
                    </div>
                </section>
            </div>

            <div class="space-y-6">
                <section
                    class="space-y-4 rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
                >
                    <h2 class="text-sm font-semibold">Issuer signature</h2>
                    <SignaturePad
                        v-model="form.issuer_signature"
                        label="Sign as issuer"
                    />
                </section>

                <section
                    class="space-y-3 rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
                >
                    <label class="text-sm font-semibold" for="notes">
                        Notes
                    </label>
                    <textarea
                        id="notes"
                        v-model="form.notes"
                        rows="3"
                        class="flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                    ></textarea>
                </section>

                <div class="flex flex-col gap-2">
                    <Button type="submit" :disabled="form.processing">
                        {{ form.processing ? 'Saving…' : 'Issue' }}
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="form.processing"
                        @click="submit(false)"
                    >
                        Save as draft
                    </Button>
                </div>
            </div>
        </form>
    </div>
</template>
