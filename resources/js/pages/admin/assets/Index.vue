<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Boxes, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import {
    destroy,
    store,
    update,
} from '@/actions/App/Http/Controllers/Admin/AssetController';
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
import * as adminAssets from '@/routes/admin/assets';

const { confirm } = useConfirm();

type Option = { value: string; label: string };

type Asset = {
    id: number;
    asset_tag: string | null;
    type: string;
    type_label: string;
    name: string;
    brand_model: string | null;
    serial_number: string | null;
    condition: string;
    condition_label: string;
    status: string;
    status_label: string;
    notes: string | null;
    current_holder: string | null;
};

const props = defineProps<{
    assets: Asset[];
    assetTypes: Option[];
    conditions: Option[];
    statuses: Option[];
}>();

const search = ref('');
const typeFilter = ref('all');
const statusFilter = ref('all');

const filteredAssets = computed(() => {
    const term = search.value.trim().toLowerCase();

    return props.assets.filter((asset) => {
        if (typeFilter.value !== 'all' && asset.type !== typeFilter.value) {
            return false;
        }

        if (
            statusFilter.value !== 'all' &&
            asset.status !== statusFilter.value
        ) {
            return false;
        }

        if (term === '') {
            return true;
        }

        return [
            asset.name,
            asset.asset_tag,
            asset.brand_model,
            asset.serial_number,
            asset.current_holder,
        ]
            .filter(Boolean)
            .some((value) => value!.toLowerCase().includes(term));
    });
});

const statusClasses: Record<string, string> = {
    available: 'bg-emerald-500/10 text-emerald-600',
    assigned: 'bg-amber-500/10 text-amber-600',
    retired: 'bg-muted text-muted-foreground',
};

const dialogOpen = ref(false);
const editingId = ref<number | null>(null);

const form = useForm({
    asset_tag: '',
    type: '',
    name: '',
    brand_model: '',
    serial_number: '',
    condition: '',
    status: 'available',
    notes: '',
});

const openCreate = () => {
    editingId.value = null;
    form.reset();
    form.status = 'available';
    dialogOpen.value = true;
};

const openEdit = (asset: Asset) => {
    editingId.value = asset.id;
    form.asset_tag = asset.asset_tag ?? '';
    form.type = asset.type;
    form.name = asset.name;
    form.brand_model = asset.brand_model ?? '';
    form.serial_number = asset.serial_number ?? '';
    form.condition = asset.condition;
    form.status = asset.status;
    form.notes = asset.notes ?? '';
    dialogOpen.value = true;
};

const closeDialog = () => {
    dialogOpen.value = false;
    editingId.value = null;
    form.reset();
    form.status = 'available';
};

const submit = () => {
    const onSuccess = () => closeDialog();

    if (editingId.value !== null) {
        form.put(update.url(editingId.value), {
            preserveScroll: true,
            onSuccess,
        });

        return;
    }

    form.post(store.url(), { preserveScroll: true, onSuccess });
};

const remove = async (asset: Asset) => {
    const ok = await confirm({
        title: 'Delete asset?',
        message: `Delete "${asset.name}"? Assets with issuance history should be retired instead.`,
        confirmLabel: 'Delete',
    });

    if (!ok) {
        return;
    }

    router.delete(destroy.url(asset.id), { preserveScroll: true });
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Assets', href: adminAssets.index() },
        ],
    },
});
</script>

<template>
    <Head title="Assets" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Assets"
            description="Track company-owned equipment and its current holders."
        >
            <template #actions>
                <Button type="button" variant="secondary" @click="openCreate">
                    <Plus class="h-4 w-4" />
                    New Asset
                </Button>
            </template>
        </PageHeader>

        <div
            v-if="assets.length === 0"
            class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-sidebar-border/70 bg-card py-20 text-center dark:border-sidebar-border"
        >
            <div
                class="grid h-12 w-12 place-items-center rounded-full bg-primary/10 text-primary"
            >
                <Boxes class="h-5 w-5" />
            </div>
            <p class="text-sm font-medium">No assets yet</p>
            <Button type="button" class="mt-2" @click="openCreate">
                <Plus class="h-4 w-4" />
                New Asset
            </Button>
        </div>

        <template v-else>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <Input
                    v-model="search"
                    placeholder="Search by name, tag, serial or holder…"
                    class="sm:max-w-xs"
                />
                <Select v-model="typeFilter">
                    <SelectTrigger class="sm:w-48">
                        <SelectValue placeholder="All types" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">All types</SelectItem>
                        <SelectItem
                            v-for="option in assetTypes"
                            :key="option.value"
                            :value="option.value"
                        >
                            {{ option.label }}
                        </SelectItem>
                    </SelectContent>
                </Select>
                <Select v-model="statusFilter">
                    <SelectTrigger class="sm:w-44">
                        <SelectValue placeholder="All statuses" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">All statuses</SelectItem>
                        <SelectItem
                            v-for="option in statuses"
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
                                Asset
                            </th>
                            <th class="px-5 py-3 text-left font-semibold">
                                Type
                            </th>
                            <th class="px-5 py-3 text-left font-semibold">
                                Serial / Tag
                            </th>
                            <th class="px-5 py-3 text-left font-semibold">
                                Condition
                            </th>
                            <th class="px-5 py-3 text-left font-semibold">
                                Status
                            </th>
                            <th class="px-5 py-3 text-left font-semibold">
                                Holder
                            </th>
                            <th class="px-5 py-3 text-right font-semibold">
                                Actions
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-sidebar-border/60">
                        <tr
                            v-for="asset in filteredAssets"
                            :key="asset.id"
                            class="hover:bg-muted/20"
                        >
                            <td class="px-5 py-3">
                                <p class="font-medium">{{ asset.name }}</p>
                                <p
                                    v-if="asset.brand_model"
                                    class="mt-0.5 truncate text-xs text-muted-foreground"
                                >
                                    {{ asset.brand_model }}
                                </p>
                            </td>
                            <td class="px-5 py-3 text-muted-foreground">
                                {{ asset.type_label }}
                            </td>
                            <td class="px-5 py-3 text-muted-foreground">
                                <p>{{ asset.serial_number ?? '—' }}</p>
                                <p
                                    v-if="asset.asset_tag"
                                    class="mt-0.5 text-xs"
                                >
                                    {{ asset.asset_tag }}
                                </p>
                            </td>
                            <td class="px-5 py-3 text-muted-foreground">
                                {{ asset.condition_label }}
                            </td>
                            <td class="px-5 py-3">
                                <span
                                    :class="[
                                        'rounded-full px-2.5 py-1 text-xs font-medium',
                                        statusClasses[asset.status] ??
                                            'bg-muted text-muted-foreground',
                                    ]"
                                >
                                    {{ asset.status_label }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-muted-foreground">
                                {{ asset.current_holder ?? '—' }}
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex justify-end gap-2">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        @click="openEdit(asset)"
                                    >
                                        <Pencil class="h-4 w-4" />
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="destructive"
                                        size="sm"
                                        @click="remove(asset)"
                                    >
                                        <Trash2 class="h-4 w-4" />
                                    </Button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="filteredAssets.length === 0">
                            <td
                                colspan="7"
                                class="px-5 py-10 text-center text-sm text-muted-foreground"
                            >
                                No assets match your filters.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </template>

        <Dialog
            :open="dialogOpen"
            @update:open="(v) => (v ? (dialogOpen = true) : closeDialog())"
        >
            <DialogContent class="sm:max-w-lg">
                <form class="space-y-5" @submit.prevent="submit">
                    <DialogHeader>
                        <DialogTitle>
                            {{
                                editingId === null ? 'New Asset' : 'Edit Asset'
                            }}
                        </DialogTitle>
                        <DialogDescription>
                            Catalog one physical item. Retire assets with
                            history instead of deleting them.
                        </DialogDescription>
                    </DialogHeader>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="text-sm font-medium" for="type">
                                Type
                            </label>
                            <Select v-model="form.type">
                                <SelectTrigger id="type" class="mt-2 w-full">
                                    <SelectValue placeholder="Select type" />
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
                                class="mt-2"
                                :message="form.errors.type"
                            />
                        </div>

                        <div>
                            <label class="text-sm font-medium" for="asset_tag">
                                Asset tag
                            </label>
                            <Input
                                id="asset_tag"
                                v-model="form.asset_tag"
                                class="mt-2"
                                placeholder="Optional"
                            />
                            <InputError
                                class="mt-2"
                                :message="form.errors.asset_tag"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="text-sm font-medium" for="name"
                            >Name</label
                        >
                        <Input id="name" v-model="form.name" class="mt-2" />
                        <InputError class="mt-2" :message="form.errors.name" />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label
                                class="text-sm font-medium"
                                for="brand_model"
                            >
                                Brand / Model
                            </label>
                            <Input
                                id="brand_model"
                                v-model="form.brand_model"
                                class="mt-2"
                                placeholder="Optional"
                            />
                        </div>

                        <div>
                            <label
                                class="text-sm font-medium"
                                for="serial_number"
                            >
                                Serial number
                            </label>
                            <Input
                                id="serial_number"
                                v-model="form.serial_number"
                                class="mt-2"
                                placeholder="Optional"
                            />
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="text-sm font-medium" for="condition">
                                Condition
                            </label>
                            <Select v-model="form.condition">
                                <SelectTrigger
                                    id="condition"
                                    class="mt-2 w-full"
                                >
                                    <SelectValue
                                        placeholder="Select condition"
                                    />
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
                                :message="form.errors.condition"
                            />
                        </div>

                        <div>
                            <label class="text-sm font-medium" for="status">
                                Status
                            </label>
                            <Select v-model="form.status">
                                <SelectTrigger id="status" class="mt-2 w-full">
                                    <SelectValue placeholder="Select status" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="option in statuses"
                                        :key="option.value"
                                        :value="option.value"
                                    >
                                        {{ option.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError
                                class="mt-2"
                                :message="form.errors.status"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="text-sm font-medium" for="notes">
                            Notes
                        </label>
                        <textarea
                            id="notes"
                            v-model="form.notes"
                            rows="2"
                            class="mt-2 flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                        ></textarea>
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="closeDialog"
                        >
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="form.processing">
                            {{
                                form.processing
                                    ? 'Saving...'
                                    : editingId === null
                                      ? 'Create'
                                      : 'Save'
                            }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
