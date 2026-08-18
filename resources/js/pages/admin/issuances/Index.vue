<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ClipboardList, Eye, Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { destroy } from '@/actions/App/Http/Controllers/Admin/IssuanceController';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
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

type Issuance = {
    id: number;
    employee_name: string | null;
    issued_date: string;
    status: string;
    status_label: string;
    items_count: number;
};

const props = defineProps<{ issuances: Issuance[] }>();

const search = ref('');
const statusFilter = ref('all');

const statusOptions = [
    { value: 'draft', label: 'Draft' },
    { value: 'pending', label: 'Pending Acknowledgment' },
    { value: 'acknowledged', label: 'Acknowledged' },
    { value: 'returned', label: 'Returned' },
];

const statusClasses: Record<string, string> = {
    draft: 'bg-muted text-muted-foreground',
    pending: 'bg-amber-500/10 text-amber-600',
    acknowledged: 'bg-emerald-500/10 text-emerald-600',
    returned: 'bg-sky-500/10 text-sky-600',
};

const filtered = computed(() => {
    const term = search.value.trim().toLowerCase();

    return props.issuances.filter((issuance) => {
        if (
            statusFilter.value !== 'all' &&
            issuance.status !== statusFilter.value
        ) {
            return false;
        }

        if (term === '') {
            return true;
        }

        return (issuance.employee_name ?? '').toLowerCase().includes(term);
    });
});

// An acknowledged issuance carries the employee's signature, so the warning
// spells that out rather than blocking the delete.
const isSigned = (issuance: Issuance) =>
    issuance.status === 'acknowledged' || issuance.status === 'returned';

const remove = async (issuance: Issuance) => {
    const ok = await confirm({
        title: 'Delete issuance?',
        message: isSigned(issuance)
            ? `This issuance was signed by ${issuance.employee_name ?? 'the employee'}. Deleting it destroys the signed agreement and its signatures for good. Its assets return to the available pool and any accounts granted with it are removed.`
            : `Delete the issuance for ${issuance.employee_name ?? 'this employee'}? Its assets return to the available pool and any accounts granted with it are removed.`,
        confirmLabel: 'Delete',
    });

    if (!ok) {
        return;
    }

    router.delete(destroy.url(issuance.id), { preserveScroll: true });
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Issuances', href: adminIssuances.index() },
        ],
    },
});
</script>

<template>
    <Head title="Issuances" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Issuances"
            description="Issue assets and accounts to employees under a signed agreement."
        >
            <template #actions>
                <Button as-child variant="secondary">
                    <Link :href="adminIssuances.create()">
                        <Plus class="h-4 w-4" />
                        New Issuance
                    </Link>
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
                <ClipboardList class="h-5 w-5" />
            </div>
            <p class="text-sm font-medium">No issuances yet</p>
            <Button as-child class="mt-2">
                <Link :href="adminIssuances.create()">
                    <Plus class="h-4 w-4" />
                    New Issuance
                </Link>
            </Button>
        </div>

        <template v-else>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <Input
                    v-model="search"
                    placeholder="Search by employee…"
                    class="sm:max-w-xs"
                />
                <Select v-model="statusFilter">
                    <SelectTrigger class="sm:w-56">
                        <SelectValue placeholder="All statuses" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">All statuses</SelectItem>
                        <SelectItem
                            v-for="option in statusOptions"
                            :key="option.value"
                            :value="option.value"
                        >
                            {{ option.label }}
                        </SelectItem>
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
                                Issued
                            </th>
                            <th class="px-5 py-3 text-left font-semibold">
                                Items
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
                            v-for="issuance in filtered"
                            :key="issuance.id"
                            class="hover:bg-muted/20"
                        >
                            <td class="px-5 py-3 font-medium">
                                {{ issuance.employee_name ?? '—' }}
                            </td>
                            <td class="px-5 py-3 text-muted-foreground">
                                {{ issuance.issued_date }}
                            </td>
                            <td class="px-5 py-3 tabular-nums">
                                {{ issuance.items_count }}
                            </td>
                            <td class="px-5 py-3">
                                <span
                                    :class="[
                                        'rounded-full px-2.5 py-1 text-xs font-medium',
                                        statusClasses[issuance.status] ??
                                            'bg-muted text-muted-foreground',
                                    ]"
                                >
                                    {{ issuance.status_label }}
                                </span>
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex justify-end gap-2">
                                    <Button
                                        as-child
                                        variant="outline"
                                        size="sm"
                                    >
                                        <Link
                                            :href="
                                                adminIssuances.show(issuance.id)
                                            "
                                        >
                                            <Eye class="h-4 w-4" />
                                            View
                                        </Link>
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="destructive"
                                        size="sm"
                                        title="Delete issuance"
                                        @click="remove(issuance)"
                                    >
                                        <Trash2 class="h-4 w-4" />
                                    </Button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="filtered.length === 0">
                            <td
                                colspan="5"
                                class="px-5 py-10 text-center text-sm text-muted-foreground"
                            >
                                No issuances match your filters.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </template>
    </div>
</template>
