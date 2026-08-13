<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    Briefcase,
    FileText,
    Pencil,
    Plus,
    Target,
    Trash2,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import {
    destroy,
    store,
    update,
} from '@/actions/App/Http/Controllers/Admin/PositionController';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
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
import * as adminPositions from '@/routes/admin/positions';
import * as positionJobDescription from '@/routes/admin/positions/job-description';
import * as positionKpis from '@/routes/admin/positions/kpis';

const { confirm } = useConfirm();

type Position = {
    id: number;
    title: string;
    description: string | null;
    is_active: boolean;
    department_id: number | null;
    department_name: string | null;
    employees_count: number;
};

defineProps<{
    positions: Position[];
    departments: { id: number; name: string }[];
}>();

const dialogOpen = ref(false);
const editingId = ref<number | null>(null);

const form = useForm({
    title: '',
    department_id: '' as number | '' | null,
    description: '',
    is_active: true,
});

const departmentValue = computed({
    get: () =>
        form.department_id === '' || form.department_id === null
            ? 'none'
            : String(form.department_id),
    set: (value: string) => {
        form.department_id = value === 'none' ? '' : Number(value);
    },
});

const openCreate = () => {
    editingId.value = null;
    form.reset();
    form.is_active = true;
    dialogOpen.value = true;
};

const openEdit = (position: Position) => {
    editingId.value = position.id;
    form.title = position.title;
    form.department_id = position.department_id ?? '';
    form.description = position.description ?? '';
    form.is_active = position.is_active;
    dialogOpen.value = true;
};

const closeDialog = () => {
    dialogOpen.value = false;
    editingId.value = null;
    form.reset();
    form.is_active = true;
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

const remove = async (position: Position) => {
    const ok = await confirm({
        title: 'Delete position?',
        message: `Delete the "${position.title}" position?`,
        confirmLabel: 'Delete',
    });

    if (!ok) {
        return;
    }

    router.delete(destroy.url(position.id), { preserveScroll: true });
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Positions', href: adminPositions.index() },
        ],
    },
});
</script>

<template>
    <Head title="Positions" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Positions"
            description="Define job titles and roles within each department."
        >
            <template #actions>
                <Button type="button" variant="secondary" @click="openCreate">
                    <Plus class="h-4 w-4" />
                    New Position
                </Button>
            </template>
        </PageHeader>

        <div
            v-if="positions.length === 0"
            class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-sidebar-border/70 bg-card py-20 text-center dark:border-sidebar-border"
        >
            <div
                class="grid h-12 w-12 place-items-center rounded-full bg-primary/10 text-primary"
            >
                <Briefcase class="h-5 w-5" />
            </div>
            <p class="text-sm font-medium">No positions yet</p>
            <Button type="button" class="mt-2" @click="openCreate">
                <Plus class="h-4 w-4" />
                New Position
            </Button>
        </div>

        <Card v-else class="gap-0 overflow-x-auto py-0">
            <table class="w-full text-sm">
                <thead class="border-b border-sidebar-border/60 bg-muted/30">
                    <tr class="text-xs text-muted-foreground">
                        <th class="px-5 py-3 text-left font-semibold">Title</th>
                        <th class="px-5 py-3 text-left font-semibold">
                            Department
                        </th>
                        <th class="px-5 py-3 text-left font-semibold">Staff</th>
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
                        v-for="position in positions"
                        :key="position.id"
                        class="hover:bg-muted/20"
                    >
                        <td class="px-5 py-3">
                            <p class="font-medium">{{ position.title }}</p>
                            <p
                                v-if="position.description"
                                class="mt-0.5 truncate text-xs text-muted-foreground"
                            >
                                {{ position.description }}
                            </p>
                        </td>
                        <td class="px-5 py-3 text-muted-foreground">
                            {{ position.department_name ?? '—' }}
                        </td>
                        <td class="px-5 py-3 tabular-nums">
                            {{ position.employees_count }}
                        </td>
                        <td class="px-5 py-3">
                            <Badge
                                variant="secondary"
                                :class="
                                    position.is_active
                                        ? 'bg-emerald-500/10 text-emerald-600'
                                        : 'bg-muted text-muted-foreground'
                                "
                            >
                                {{ position.is_active ? 'Active' : 'Inactive' }}
                            </Badge>
                        </td>
                        <td class="px-5 py-3">
                            <div class="flex justify-end gap-2">
                                <Button
                                    as-child
                                    variant="outline"
                                    size="sm"
                                    title="Job Description"
                                >
                                    <Link
                                        :href="
                                            positionJobDescription.edit(
                                                position.id,
                                            ).url
                                        "
                                    >
                                        <FileText class="h-4 w-4" />
                                    </Link>
                                </Button>
                                <Button
                                    as-child
                                    variant="outline"
                                    size="sm"
                                    title="KPIs"
                                >
                                    <Link
                                        :href="
                                            positionKpis.index(position.id).url
                                        "
                                    >
                                        <Target class="h-4 w-4" />
                                    </Link>
                                </Button>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    @click="openEdit(position)"
                                >
                                    <Pencil class="h-4 w-4" />
                                </Button>
                                <Button
                                    type="button"
                                    variant="destructive"
                                    size="sm"
                                    @click="remove(position)"
                                >
                                    <Trash2 class="h-4 w-4" />
                                </Button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </Card>

        <Dialog
            :open="dialogOpen"
            @update:open="(v) => (v ? (dialogOpen = true) : closeDialog())"
        >
            <DialogContent class="sm:max-w-lg">
                <form class="space-y-5" @submit.prevent="submit">
                    <DialogHeader>
                        <DialogTitle>
                            {{
                                editingId === null
                                    ? 'New Position'
                                    : 'Edit Position'
                            }}
                        </DialogTitle>
                        <DialogDescription>
                            Positions can optionally belong to a department.
                        </DialogDescription>
                    </DialogHeader>

                    <div>
                        <label class="text-sm font-medium" for="title">
                            Title
                        </label>
                        <Input id="title" v-model="form.title" class="mt-2" />
                        <InputError class="mt-2" :message="form.errors.title" />
                    </div>

                    <div>
                        <label class="text-sm font-medium" for="department">
                            Department
                        </label>
                        <Select v-model="departmentValue">
                            <SelectTrigger id="department" class="mt-2 w-full">
                                <SelectValue placeholder="— No department —" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="none">
                                    — No department —
                                </SelectItem>
                                <SelectItem
                                    v-for="d in departments"
                                    :key="d.id"
                                    :value="String(d.id)"
                                >
                                    {{ d.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError
                            class="mt-2"
                            :message="form.errors.department_id"
                        />
                    </div>

                    <div>
                        <label class="text-sm font-medium" for="description">
                            Description
                        </label>
                        <textarea
                            id="description"
                            v-model="form.description"
                            rows="3"
                            class="mt-2 flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                        ></textarea>
                    </div>

                    <label class="flex items-center gap-3 text-sm">
                        <input
                            v-model="form.is_active"
                            type="checkbox"
                            class="size-4 rounded border-input"
                        />
                        Active
                    </label>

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
