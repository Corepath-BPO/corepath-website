<script setup lang="ts">
import { Download } from 'lucide-vue-next';
import DocumentFrame from '@/components/DocumentFrame.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogHeader,
    DialogScrollContent,
    DialogTitle,
} from '@/components/ui/dialog';
import * as disciplinaryAttachments from '@/routes/disciplinary-records/attachments';

export type PreviewableFile = {
    id: number;
    name: string;
    /** 'pdf' and 'image' open here; anything else is only downloaded. */
    preview_kind: string;
};

const open = defineModel<boolean>('open', { required: true });

defineProps<{
    recordId: number;
    file: PreviewableFile | null;
}>();
</script>

<template>
    <Dialog v-model:open="open">
        <DialogScrollContent v-if="file" class="sm:max-w-4xl">
            <DialogHeader>
                <DialogTitle class="truncate pr-8 text-left">
                    {{ file.name }}
                </DialogTitle>
            </DialogHeader>

            <DocumentFrame
                v-if="file.preview_kind === 'pdf'"
                :src="disciplinaryAttachments.preview.url([recordId, file.id])"
                :title="file.name"
                class="h-[75vh] w-full rounded-md border"
            />
            <img
                v-else
                :src="disciplinaryAttachments.preview.url([recordId, file.id])"
                :alt="file.name"
                class="max-h-[75vh] w-full rounded-md border object-contain"
            />

            <div class="flex justify-end">
                <Button as-child variant="outline" size="sm">
                    <a
                        :href="
                            disciplinaryAttachments.show.url([
                                recordId,
                                file.id,
                            ])
                        "
                    >
                        <Download class="h-4 w-4" />
                        Download
                    </a>
                </Button>
            </div>
        </DialogScrollContent>
    </Dialog>
</template>
