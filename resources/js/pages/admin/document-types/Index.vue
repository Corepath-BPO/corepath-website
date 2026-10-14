<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { FileText, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import {
    destroy,
    store,
    update,
} from '@/actions/App/Http/Controllers/Admin/DocumentTypeController';
import EmptyState from '@/components/EmptyState.vue';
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
import { Switch } from '@/components/ui/switch';
import { useConfirm } from '@/composables/useConfirm';
import { dashboard } from '@/routes';
import * as adminDocumentTypes from '@/routes/admin/document-types';
import * as adminDocuments from '@/routes/admin/documents';

const { confirm } = useConfirm();

type DocumentTypeRow = {
    id: number;
    name: string;
    is_required: boolean;
    sort_order: number;
    documents_count: number;
    marks_count: number;
};

defineProps<{ types: DocumentTypeRow[] }>();

const page = usePage();
const deleteError = computed(
    () => (page.props.errors as Record<string, string>).type,
);

const dialogOpen = ref(false);
const editingId = ref<number | null>(null);

const form = useForm({
    name: '',
    is_required: false,
    sort_order: 0 as number,
});

const openCreate = () => {
    editingId.value = null;
    form.reset();
    form.clearErrors();
    dialogOpen.value = true;
};

const openEdit = (type: DocumentTypeRow) => {
    editingId.value = type.id;
    form.name = type.name;
    form.is_required = type.is_required;
    form.sort_order = type.sort_order;
    form.clearErrors();
    dialogOpen.value = true;
};

const closeDialog = () => {
    dialogOpen.value = false;
    editingId.value = null;
    form.reset();
    form.clearErrors();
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

const remove = async (type: DocumentTypeRow) => {
    const ok = await confirm({
        title: 'Delete document type?',
        message:
            `Delete the "${type.name}" document type?` +
            (type.marks_count > 0
                ? ` ${type.marks_count} HR mark${type.marks_count === 1 ? '' : 's'} (received / N/A) will be removed.`
                : ''),
        confirmLabel: 'Delete',
    });

    if (!ok) {
        return;
    }

    router.delete(destroy.url(type.id), { preserveScroll: true });
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Documents', href: adminDocuments.index() },
            { title: 'Document Types', href: adminDocumentTypes.index() },
        ],
    },
});
</script>

<template>
    <Head title="Document Types" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Document Types"
            description="The kinds of file kept on an employee's record. Required types are the columns of the Documents checklist."
        >
            <template #actions>
                <Button type="button" variant="secondary" @click="openCreate">
                    <Plus class="h-4 w-4" />
                    Add Type
                </Button>
            </template>
        </PageHeader>

        <InputError :message="deleteError" />

        <EmptyState
            v-if="types.length === 0"
            :icon="FileText"
            title="No document types yet"
        >
            <Button type="button" @click="openCreate">
                <Plus class="h-4 w-4" />
                Add Type
            </Button>
        </EmptyState>

        <Card v-else class="gap-0 overflow-x-auto py-0">
            <table class="w-full text-sm">
                <thead class="border-b border-sidebar-border/60 bg-muted/30">
                    <tr class="text-xs text-muted-foreground">
                        <th class="px-5 py-3 text-left font-semibold">Order</th>
                        <th class="px-5 py-3 text-left font-semibold">Name</th>
                        <th class="px-5 py-3 text-left font-semibold">
                            Required
                        </th>
                        <th class="px-5 py-3 text-left font-semibold">Files</th>
                        <th class="px-5 py-3 text-right font-semibold">
                            Actions
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-sidebar-border/60">
                    <tr
                        v-for="type in types"
                        :key="type.id"
                        class="hover:bg-muted/20"
                    >
                        <td class="px-5 py-3 tabular-nums">
                            {{ type.sort_order }}
                        </td>
                        <td class="px-5 py-3 font-medium">{{ type.name }}</td>
                        <td class="px-5 py-3">
                            <Badge
                                v-if="type.is_required"
                                variant="secondary"
                                class="bg-emerald-500/10 text-emerald-600"
                            >
                                Required
                            </Badge>
                            <span v-else class="text-muted-foreground">—</span>
                        </td>
                        <td class="px-5 py-3 tabular-nums">
                            {{ type.documents_count }}
                        </td>
                        <td class="px-5 py-3">
                            <div class="flex justify-end gap-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    @click="openEdit(type)"
                                >
                                    <Pencil class="h-4 w-4" />
                                </Button>
                                <Button
                                    type="button"
                                    variant="destructive"
                                    size="sm"
                                    :disabled="type.documents_count > 0"
                                    :title="
                                        type.documents_count > 0
                                            ? 'Has files — switch Required off instead'
                                            : undefined
                                    "
                                    @click="remove(type)"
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
                                    ? 'Add Document Type'
                                    : 'Edit Document Type'
                            }}
                        </DialogTitle>
                        <DialogDescription>
                            Required types are the columns of the Documents
                            checklist.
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
                        <label class="text-sm font-medium" for="sort_order"
                            >Order</label
                        >
                        <Input
                            id="sort_order"
                            v-model.number="form.sort_order"
                            type="number"
                            min="0"
                            class="mt-2"
                        />
                        <InputError
                            class="mt-2"
                            :message="form.errors.sort_order"
                        />
                    </div>

                    <div class="flex items-center justify-between gap-3">
                        <label class="text-sm font-medium" for="is_required"
                            >Required</label
                        >
                        <Switch id="is_required" v-model="form.is_required" />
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
