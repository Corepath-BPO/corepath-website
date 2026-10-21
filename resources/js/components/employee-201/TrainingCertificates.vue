<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Award, Download, Eye, Paperclip, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import FilePreviewDialog from '@/components/FilePreviewDialog.vue';
import type { ViewableFile } from '@/components/FilePreviewDialog.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { useConfirm } from '@/composables/useConfirm';

const { confirm } = useConfirm();

export type TrainingCertificate = {
    id: number;
    original_name: string;
    size: number;
    uploaded_at: string | null;
    download_url: string;
    preview_url: string;
    /** 'pdf' or 'image' when it can be viewed in place, else 'none'. */
    preview_kind: string;
    delete_url: string;
};

const props = defineProps<{
    certificates: TrainingCertificate[];
    /** Upload endpoint for this training row. */
    storeUrl: string;
    canEdit: boolean;
}>();

const fileInput = ref<HTMLInputElement | null>(null);

const form = useForm<{ files: File[] }>({ files: [] });

/** The first problem with the batch or any one file in it. */
const uploadError = computed(
    () =>
        form.errors.files ??
        Object.entries(form.errors).find(([key]) =>
            key.startsWith('files.'),
        )?.[1],
);

const viewing = ref<ViewableFile | null>(null);
const viewerOpen = ref(false);

function view(certificate: TrainingCertificate): void {
    viewing.value = {
        name: certificate.original_name,
        preview_url: certificate.preview_url,
        download_url: certificate.download_url,
        preview_kind: certificate.preview_kind,
    };
    viewerOpen.value = true;
}

function onFilesPicked(event: Event): void {
    const input = event.target as HTMLInputElement;
    form.files = Array.from(input.files ?? []);

    if (form.files.length === 0) {
        return;
    }

    form.post(props.storeUrl, {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => form.reset(),
        onFinish: () => {
            input.value = '';
        },
    });
}

async function remove(certificate: TrainingCertificate): Promise<void> {
    const ok = await confirm({
        title: 'Remove certificate?',
        message: `“${certificate.original_name}” will be permanently deleted.`,
        confirmLabel: 'Remove',
    });

    if (!ok) {
        return;
    }

    router.delete(certificate.delete_url, { preserveScroll: true });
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
    <div class="grid gap-2">
        <p class="text-xs tracking-wide text-muted-foreground uppercase">
            Certificates
        </p>

        <ul v-if="certificates.length" class="grid gap-1.5">
            <li
                v-for="certificate in certificates"
                :key="certificate.id"
                class="flex items-center justify-between gap-2 rounded-md border px-2 py-1"
            >
                <div class="flex min-w-0 items-center gap-2">
                    <Award class="size-4 shrink-0 text-muted-foreground" />
                    <div class="min-w-0">
                        <p class="truncate text-sm">
                            {{ certificate.original_name }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {{ formatSize(certificate.size) }}
                            <span v-if="certificate.uploaded_at">
                                · {{ certificate.uploaded_at }}
                            </span>
                        </p>
                    </div>
                </div>
                <div class="flex shrink-0 items-center gap-1">
                    <Button
                        v-if="certificate.preview_kind !== 'none'"
                        size="icon"
                        variant="ghost"
                        title="View"
                        @click="view(certificate)"
                    >
                        <Eye class="size-4" />
                        <span class="sr-only">View</span>
                    </Button>
                    <Button as-child size="icon" variant="ghost">
                        <a :href="certificate.download_url" title="Download">
                            <Download class="size-4" />
                            <span class="sr-only">Download</span>
                        </a>
                    </Button>
                    <Button
                        v-if="canEdit"
                        size="icon"
                        variant="ghost"
                        title="Remove"
                        @click="remove(certificate)"
                    >
                        <Trash2 class="size-4 text-rose-600" />
                        <span class="sr-only">Remove</span>
                    </Button>
                </div>
            </li>
        </ul>
        <p v-else class="text-sm text-muted-foreground">—</p>

        <div v-if="canEdit">
            <input
                ref="fileInput"
                type="file"
                multiple
                accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                class="hidden"
                @change="onFilesPicked"
            />
            <Button
                type="button"
                size="sm"
                variant="outline"
                :disabled="form.processing"
                @click="fileInput?.click()"
            >
                <Paperclip class="mr-1 size-4" />
                {{ form.processing ? 'Uploading…' : 'Attach certificate' }}
            </Button>
            <p class="mt-1 text-xs text-muted-foreground">
                PDF, JPG or PNG, up to 10 MB each.
            </p>
            <InputError :message="uploadError" />
        </div>

        <FilePreviewDialog v-model:open="viewerOpen" :file="viewing" />
    </div>
</template>
