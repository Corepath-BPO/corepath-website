<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Download, Eye, FileText, Plus, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';
import DocumentUploadDialog from '@/components/employee-201/DocumentUploadDialog.vue';
import RequiredDocuments from '@/components/employee-201/RequiredDocuments.vue';
import type { ChecklistEntry } from '@/components/employee-201/RequiredDocuments.vue';
import FilePreviewDialog from '@/components/FilePreviewDialog.vue';
import type { ViewableFile } from '@/components/FilePreviewDialog.vue';
import { Button } from '@/components/ui/button';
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
    document_type_id: number;
    type_name: string;
    title: string | null;
    original_name: string;
    size: number;
    uploaded_at: string | null;
    download_url: string;
    preview_url: string;
    /** 'pdf' or 'image' when it can be viewed in place, else 'none'. */
    preview_kind: string;
    delete_url: string;
    /** Only present for HR; its presence makes the type editable. */
    update_url: string | null;
};

defineProps<{
    documents: DocumentRow[];
    checklist: ChecklistEntry[];
    types: Option[];
    canEdit: boolean;
    /** Collection endpoint, e.g. /my/201-file/documents */
    storeUrl: string;
}>();

const dialogOpen = ref(false);
const presetTypeId = ref<string | undefined>();

const viewing = ref<ViewableFile | null>(null);
const viewerOpen = ref(false);

function view(document: DocumentRow): void {
    viewing.value = {
        name: document.title || document.original_name,
        preview_url: document.preview_url,
        download_url: document.download_url,
        preview_kind: document.preview_kind,
    };
    viewerOpen.value = true;
}

function openUpload(typeId?: number): void {
    presetTypeId.value = typeId === undefined ? undefined : String(typeId);
    dialogOpen.value = true;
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

function refile(document: DocumentRow, typeId: string): void {
    if (
        document.update_url === null ||
        typeId === String(document.document_type_id)
    ) {
        return;
    }

    router.patch(
        document.update_url,
        { document_type_id: Number(typeId) },
        { preserveScroll: true },
    );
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
                    Required documents, then everything else on file.
                </p>
            </div>
            <Button
                v-if="canEdit"
                size="sm"
                variant="outline"
                @click="openUpload()"
            >
                <Plus class="mr-1 size-4" /> Add
            </Button>
        </header>

        <RequiredDocuments
            :checklist="checklist"
            :can-upload="true"
            @upload="openUpload"
        />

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
                            <template v-if="document.update_url === null">
                                {{ document.type_name }} ·
                            </template>
                            {{ formatSize(document.size) }}
                            <span v-if="document.uploaded_at">
                                · {{ document.uploaded_at }}
                            </span>
                        </p>
                    </div>
                </div>
                <div class="flex shrink-0 items-center gap-1">
                    <Select
                        v-if="document.update_url !== null"
                        :model-value="String(document.document_type_id)"
                        @update:model-value="
                            (value) => refile(document, String(value))
                        "
                    >
                        <SelectTrigger
                            class="h-8 w-40 text-xs"
                            aria-label="Document type"
                        >
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="option in types"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <Button
                        v-if="document.preview_kind !== 'none'"
                        size="icon"
                        variant="ghost"
                        title="View"
                        @click="view(document)"
                    >
                        <Eye class="size-4" />
                        <span class="sr-only">View</span>
                    </Button>
                    <a
                        :href="document.download_url"
                        title="Download"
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

        <FilePreviewDialog v-model:open="viewerOpen" :file="viewing" />

        <DocumentUploadDialog
            v-model:open="dialogOpen"
            :store-url="storeUrl"
            :types="types"
            :preset-type-id="presetTypeId"
        />
    </section>
</template>
