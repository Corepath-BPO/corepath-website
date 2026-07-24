<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Download, FileText, Plus, Trash2, Upload } from 'lucide-vue-next';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useConfirm } from '@/composables/useConfirm';

const { confirm } = useConfirm();

type Option = { value: string; label: string };
type DocumentRow = {
    id: number;
    category: string;
    category_label: string;
    title: string | null;
    original_name: string;
    size: number;
    uploaded_at: string | null;
    download_url: string;
    delete_url: string;
};

const props = defineProps<{
    documents: DocumentRow[];
    categories: Option[];
    canEdit: boolean;
    /** Collection endpoint, e.g. /my/201-file/documents */
    storeUrl: string;
}>();

const dialogOpen = ref(false);
const fileInput = ref<HTMLInputElement | null>(null);

const form = useForm<{
    category: string;
    title: string;
    file: File | null;
}>({
    category: props.categories[0]?.value ?? 'other',
    title: '',
    file: null,
});

function onFileChange(event: Event): void {
    const target = event.target as HTMLInputElement;
    form.file = target.files?.[0] ?? null;
}

function submit(): void {
    form.post(props.storeUrl, {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            form.reset();
            if (fileInput.value) {
                fileInput.value.value = '';
            }
            dialogOpen.value = false;
        },
    });
}

async function remove(document: DocumentRow): Promise<void> {
    const ok = await confirm({
        title: 'Remove document?',
        message: `“${document.original_name}” will be permanently deleted.`,
        confirmLabel: 'Remove',
    });
    if (!ok) {
        return;
    }

    router.delete(document.delete_url, { preserveScroll: true });
}

function formatSize(bytes: number): string {
    if (bytes < 1024) {
        return `${bytes} B`;
    }
    if (bytes < 1024 * 1024) {
        return `${(bytes / 1024).toFixed(0)} KB`;
    }
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}
</script>

<template>
    <section class="rounded-xl border bg-card">
        <header class="flex items-center justify-between gap-2 border-b p-4">
            <div>
                <h3 class="font-semibold">Attached Documents</h3>
                <p class="text-sm text-muted-foreground">
                    Appointments, diplomas, certificates, and IDs.
                </p>
            </div>
            <Button
                v-if="canEdit"
                size="sm"
                variant="outline"
                @click="dialogOpen = true"
            >
                <Plus class="mr-1 size-4" /> Add
            </Button>
        </header>

        <p
            v-if="documents.length === 0"
            class="p-6 text-center text-sm text-muted-foreground"
        >
            No documents uploaded yet.
        </p>

        <ul v-else class="divide-y">
            <li
                v-for="document in documents"
                :key="document.id"
                class="flex items-center justify-between gap-4 p-4"
            >
                <div class="flex min-w-0 items-center gap-3">
                    <FileText class="size-5 shrink-0 text-muted-foreground" />
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium">
                            {{ document.title || document.original_name }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {{ document.category_label }} ·
                            {{ formatSize(document.size) }}
                            <span v-if="document.uploaded_at">
                                · {{ document.uploaded_at }}
                            </span>
                        </p>
                    </div>
                </div>
                <div class="flex shrink-0 items-center gap-1">
                    <a
                        :href="document.download_url"
                        class="inline-flex size-9 items-center justify-center rounded-md text-muted-foreground hover:bg-accent"
                    >
                        <Download class="size-4" />
                    </a>
                    <Button
                        v-if="canEdit"
                        size="icon"
                        variant="ghost"
                        @click="remove(document)"
                    >
                        <Trash2 class="size-4 text-rose-600" />
                    </Button>
                </div>
            </li>
        </ul>

        <Dialog v-model:open="dialogOpen">
            <DialogContent class="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>Add Document</DialogTitle>
                </DialogHeader>

                <form
                    class="grid gap-4 sm:grid-cols-2"
                    @submit.prevent="submit"
                >
                    <div class="grid gap-1.5">
                        <Label>Category</Label>
                        <Select v-model="form.category">
                            <SelectTrigger>
                                <SelectValue placeholder="Select…" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="option in categories"
                                    :key="option.value"
                                    :value="option.value"
                                >
                                    {{ option.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="form.errors.category" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="document-title">Title (optional)</Label>
                        <Input
                            id="document-title"
                            v-model="form.title"
                            placeholder="e.g. Appointment Paper 2024"
                        />
                        <InputError :message="form.errors.title" />
                    </div>

                    <div class="grid gap-1.5 sm:col-span-2">
                        <Label for="document-file">File</Label>
                        <Input
                            id="document-file"
                            ref="fileInput"
                            type="file"
                            accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                            @change="onFileChange"
                        />
                        <InputError :message="form.errors.file" />
                    </div>

                    <div class="sm:col-span-2">
                        <Button
                            type="submit"
                            size="sm"
                            :disabled="form.processing || !form.file"
                        >
                            <Upload class="mr-1 size-4" /> Upload
                        </Button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>
    </section>
</template>
