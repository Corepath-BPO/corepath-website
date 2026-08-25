<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Download, Paperclip, Trash2, Upload } from 'lucide-vue-next';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { useConfirm } from '@/composables/useConfirm';

/**
 * The job description as an uploaded document.
 *
 * Shared by the employee's own job description screen and the position
 * template behind it -- the two behave identically, and writing the card twice
 * is how they would stop doing so.
 */
const props = withDefaults(
    defineProps<{
        file: { name: string | null; uploaded_at: string | null } | null;
        uploadUrl: string;
        downloadUrl: string;
        destroyUrl: string;
        /** What the document describes, for the confirmation copy. */
        subject?: string;
        /** Drop the card shell, for a page that nests this inside one. */
        bare?: boolean;
    }>(),
    { subject: 'job description', bare: false },
);

const { confirm } = useConfirm();

const fileInput = ref<HTMLInputElement | null>(null);
const form = useForm<{ file: File | null }>({ file: null });

const onFileChange = (event: Event) => {
    const chosen = (event.target as HTMLInputElement).files?.[0] ?? null;

    if (!chosen) {
        return;
    }

    form.file = chosen;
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

async function remove(): Promise<void> {
    const ok = await confirm({
        title: 'Remove uploaded job description?',
        message: 'The file is deleted. Anything written below is kept.',
        confirmLabel: 'Remove',
    });

    if (ok) {
        router.delete(props.destroyUrl, { preserveScroll: true });
    }
}
</script>

<template>
    <component :is="bare ? 'div' : Card">
        <component :is="bare ? 'div' : CardContent">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2 class="text-sm font-semibold">Uploaded document</h2>
                    <p class="mt-1 text-xs text-muted-foreground">
                        A signed or formatted {{ subject }}, if one already
                        exists. PDF or Word, up to 5 MB.
                    </p>
                </div>
                <Button
                    type="button"
                    variant="secondary"
                    size="sm"
                    :disabled="form.processing"
                    @click="fileInput?.click()"
                >
                    <Upload class="size-4" />
                    {{
                        form.processing
                            ? 'Uploading…'
                            : file
                              ? 'Replace file'
                              : 'Upload file'
                    }}
                </Button>
                <input
                    ref="fileInput"
                    type="file"
                    accept=".pdf,.doc,.docx"
                    class="hidden"
                    @change="onFileChange"
                />
            </div>

            <InputError class="mt-3" :message="form.errors.file" />

            <div
                v-if="file"
                class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-lg border bg-muted/40 px-4 py-3"
            >
                <div class="flex min-w-0 items-center gap-3">
                    <Paperclip class="size-4 shrink-0 text-primary" />
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium">
                            {{ file.name }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            Uploaded {{ file.uploaded_at }}
                        </p>
                    </div>
                </div>
                <div class="flex gap-2">
                    <Button variant="outline" size="sm" as-child>
                        <a :href="downloadUrl">
                            <Download class="size-4" />
                            Download
                        </a>
                    </Button>
                    <Button variant="destructive" size="sm" @click="remove">
                        <Trash2 class="size-4" />
                        Remove
                    </Button>
                </div>
            </div>
            <p
                v-else
                class="mt-4 rounded-lg border border-dashed px-4 py-6 text-center text-sm text-muted-foreground"
            >
                No document uploaded. Writing the sections below is enough on
                its own.
            </p>
        </component>
    </component>
</template>
