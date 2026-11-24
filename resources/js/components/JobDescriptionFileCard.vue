<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Download, Eye, Paperclip, Trash2, Upload } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import FilePreviewDialog from '@/components/FilePreviewDialog.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { useConfirm } from '@/composables/useConfirm';

export type JobDescriptionFile = {
    id: number;
    name: string;
    uploaded_at: string | null;
    /** Who filed it. Null for a reader who is not told. */
    uploaded_by: string | null;
    preview_kind: string;
    preview_url: string;
    download_url: string;
    /** Null for a reader who may not remove it. */
    destroy_url: string | null;
};

/**
 * The documents filed with a job description: the signed copy, SOPs.
 *
 * Shared by the employee's own job description screen and the position
 * template behind it -- the two behave identically, and writing the card twice
 * is how they would stop doing so. Without an upload URL it is read-only, for
 * the position's documents shown on an employee's page.
 */
const props = withDefaults(
    defineProps<{
        files: JobDescriptionFile[];
        uploadUrl?: string;
        /** What an upload from this card is filed as. */
        uploadKind?: 'document' | 'addendum';
        /** Shown in place of the list when there is nothing in it. */
        emptyText?: string;
        title?: string;
        description?: string;
        /** Drop the card shell, for a page that nests this inside one. */
        bare?: boolean;
    }>(),
    {
        uploadUrl: '',
        uploadKind: 'document',
        emptyText: '',
        title: 'Uploaded documents',
        description:
            'The signed job description, SOPs, or anything else that belongs with it. PDF or Word, up to 5 MB each, up to 10 at a time.',
        bare: false,
    },
);

const { confirm } = useConfirm();

const canManage = computed(() => props.uploadUrl !== '');

const fileInput = ref<HTMLInputElement | null>(null);
const form = useForm<{ files: File[]; kind: string }>({
    files: [],
    kind: props.uploadKind,
});

/** Validation answers per file as files.0, files.1 ...; show them all. */
const uploadErrors = computed(() =>
    Object.entries(form.errors)
        .filter(([key]) => key === 'files' || key.startsWith('files.'))
        .map(([, message]) => message),
);

const previewing = ref<JobDescriptionFile | null>(null);
const previewOpen = ref(false);

function view(file: JobDescriptionFile): void {
    previewing.value = file;
    previewOpen.value = true;
}

const onFileChange = (event: Event) => {
    const chosen = Array.from((event.target as HTMLInputElement).files ?? []);

    if (chosen.length === 0) {
        return;
    }

    form.files = chosen;
    form.post(props.uploadUrl, {
        preserveScroll: true,
        onFinish: () => {
            form.reset();

            if (fileInput.value) {
                fileInput.value.value = '';
            }
        },
    });
};

async function remove(file: JobDescriptionFile): Promise<void> {
    const ok = await confirm({
        title: `Remove ${file.name}?`,
        message: 'The file is deleted. Anything written below is kept.',
        confirmLabel: 'Remove',
    });

    if (ok && file.destroy_url) {
        router.delete(file.destroy_url, { preserveScroll: true });
    }
}
</script>

<template>
    <component :is="bare ? 'div' : Card">
        <component :is="bare ? 'div' : CardContent">
            <div
                v-if="title || canManage"
                class="flex flex-wrap items-start justify-between gap-4"
            >
                <div>
                    <h2 class="text-sm font-semibold">{{ title }}</h2>
                    <p
                        v-if="description"
                        class="mt-1 text-xs text-muted-foreground"
                    >
                        {{ description }}
                    </p>
                </div>
                <template v-if="canManage">
                    <Button
                        type="button"
                        variant="secondary"
                        size="sm"
                        :disabled="form.processing"
                        @click="fileInput?.click()"
                    >
                        <Upload class="size-4" />
                        {{ form.processing ? 'Uploading…' : 'Upload files' }}
                    </Button>
                    <input
                        ref="fileInput"
                        type="file"
                        accept=".pdf,.doc,.docx"
                        multiple
                        class="hidden"
                        @change="onFileChange"
                    />
                </template>
            </div>

            <InputError
                v-for="(message, i) in uploadErrors"
                :key="i"
                class="mt-3"
                :message="message"
            />

            <ul
                v-if="files.length"
                :class="['flex flex-col gap-2', { 'mt-4': title || canManage }]"
            >
                <li
                    v-for="file in files"
                    :key="file.id"
                    class="flex flex-wrap items-center justify-between gap-3 rounded-lg border bg-muted/40 px-4 py-3"
                >
                    <div class="flex min-w-0 items-center gap-3">
                        <Paperclip class="size-4 shrink-0 text-primary" />
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium">
                                {{ file.name }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                Uploaded {{ file.uploaded_at }}
                                <template v-if="file.uploaded_by">
                                    by {{ file.uploaded_by }}
                                </template>
                            </p>
                        </div>
                    </div>
                    <div class="flex gap-2">
                        <Button
                            v-if="file.preview_kind !== 'none'"
                            variant="outline"
                            size="sm"
                            @click="view(file)"
                        >
                            <Eye class="size-4" />
                            View
                        </Button>
                        <Button variant="outline" size="sm" as-child>
                            <a :href="file.download_url">
                                <Download class="size-4" />
                                Download
                            </a>
                        </Button>
                        <Button
                            v-if="canManage"
                            variant="destructive"
                            size="sm"
                            @click="remove(file)"
                        >
                            <Trash2 class="size-4" />
                            Remove
                        </Button>
                    </div>
                </li>
            </ul>
            <p
                v-else
                :class="{ 'mt-4': title || canManage }"
                class="rounded-lg border border-dashed px-4 py-6 text-center text-sm text-muted-foreground"
            >
                <template v-if="emptyText">{{ emptyText }}</template>
                <template v-else-if="canManage">
                    No documents uploaded. Writing the sections below is enough
                    on its own.
                </template>
                <template v-else>No documents uploaded.</template>
            </p>

            <FilePreviewDialog v-model:open="previewOpen" :file="previewing" />
        </component>
    </component>
</template>
