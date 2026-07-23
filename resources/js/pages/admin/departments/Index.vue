<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Building2, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';
import {
    destroy,
    store,
    update,
} from '@/actions/App/Http/Controllers/Admin/DepartmentController';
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
import { useConfirm } from '@/composables/useConfirm';
import { dashboard } from '@/routes';
import * as adminDepartments from '@/routes/admin/departments';

const { confirm } = useConfirm();

type Department = {
    id: number;
    name: string;
    description: string | null;
    is_active: boolean;
    positions_count: number;
    employees_count: number;
};

defineProps<{ departments: Department[] }>();

const dialogOpen = ref(false);
const editingId = ref<number | null>(null);

const form = useForm({
    name: '',
    description: '',
    is_active: true,
});

const openCreate = () => {
    editingId.value = null;
    form.reset();
    form.is_active = true;
    dialogOpen.value = true;
};

const openEdit = (department: Department) => {
    editingId.value = department.id;
    form.name = department.name;
    form.description = department.description ?? '';
    form.is_active = department.is_active;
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

const remove = async (department: Department) => {
    const ok = await confirm({
        title: 'Delete department?',
        message: `Delete the "${department.name}" department? Positions and staff keep working but lose this assignment.`,
        confirmLabel: 'Delete',
    });

    if (!ok) {
        return;
    }

    router.delete(destroy.url(department.id), { preserveScroll: true });
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Departments', href: adminDepartments.index() },
        ],
    },
});
</script>

<template>
    <Head title="Departments" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Departments"
            description="Organize your workforce into departments."
        >
            <template #actions>
                <Button type="button" variant="secondary" @click="openCreate">
                    <Plus class="h-4 w-4" />
                    New Department
                </Button>
            </template>
        </PageHeader>

        <div
            v-if="departments.length === 0"
            class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-sidebar-border/70 bg-card py-20 text-center dark:border-sidebar-border"
        >
            <div
                class="grid h-12 w-12 place-items-center rounded-full bg-primary/10 text-primary"
            >
                <Building2 class="h-5 w-5" />
            </div>
            <p class="text-sm font-medium">No departments yet</p>
            <Button type="button" class="mt-2" @click="openCreate">
                <Plus class="h-4 w-4" />
                New Department
            </Button>
        </div>

        <div
            v-else
            class="overflow-x-auto rounded-xl border border-sidebar-border/70 bg-card dark:border-sidebar-border"
        >
            <table class="w-full text-sm">
                <thead class="border-b border-sidebar-border/60 bg-muted/30">
                    <tr class="text-xs text-muted-foreground">
                        <th class="px-5 py-3 text-left font-semibold">Name</th>
                        <th class="px-5 py-3 text-left font-semibold">
                            Positions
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
                        v-for="department in departments"
                        :key="department.id"
                        class="hover:bg-muted/20"
                    >
                        <td class="px-5 py-3">
                            <p class="font-medium">{{ department.name }}</p>
                            <p
                                v-if="department.description"
                                class="mt-0.5 truncate text-xs text-muted-foreground"
                            >
                                {{ department.description }}
                            </p>
                        </td>
                        <td class="px-5 py-3 tabular-nums">
                            {{ department.positions_count }}
                        </td>
                        <td class="px-5 py-3 tabular-nums">
                            {{ department.employees_count }}
                        </td>
                        <td class="px-5 py-3">
                            <span
                                :class="[
                                    'rounded-full px-2.5 py-1 text-xs font-medium',
                                    department.is_active
                                        ? 'bg-emerald-500/10 text-emerald-600'
                                        : 'bg-muted text-muted-foreground',
                                ]"
                            >
                                {{
                                    department.is_active ? 'Active' : 'Inactive'
                                }}
                            </span>
                        </td>
                        <td class="px-5 py-3">
                            <div class="flex justify-end gap-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    @click="openEdit(department)"
                                >
                                    <Pencil class="h-4 w-4" />
                                </Button>
                                <Button
                                    type="button"
                                    variant="destructive"
                                    size="sm"
                                    @click="remove(department)"
                                >
                                    <Trash2 class="h-4 w-4" />
                                </Button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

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
                                    ? 'New Department'
                                    : 'Edit Department'
                            }}
                        </DialogTitle>
                        <DialogDescription>
                            Departments group positions and staff together.
                        </DialogDescription>
                    </DialogHeader>

                    <div>
                        <label class="text-sm font-medium" for="name"
                            >Name</label
                        >
                        <Input id="name" v-model="form.name" class="mt-2" />
                        <InputError class="mt-2" :message="form.errors.name" />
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
                        <InputError
                            class="mt-2"
                            :message="form.errors.description"
                        />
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
