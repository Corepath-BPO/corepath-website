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

export type ViewableFile = {
    name: string;
    preview_url: string;
    download_url: string;
    /** 'pdf' and 'image' open here; anything else is only downloaded. */
    preview_kind: string;
};

const open = defineModel<boolean>('open', { required: true });

defineProps<{
    file: ViewableFile | null;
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
                :src="file.preview_url"
                :title="file.name"
                class="h-[75vh] w-full rounded-md border"
            />
            <img
                v-else-if="file.preview_kind === 'image'"
                :src="file.preview_url"
                :alt="file.name"
                class="max-h-[75vh] w-full rounded-md border object-contain"
            />
            <p v-else class="py-10 text-center text-sm text-muted-foreground">
                This file type cannot be shown here. Download it to open it.
            </p>

            <div class="flex justify-end">
                <Button as-child variant="outline" size="sm">
                    <a :href="file.download_url">
                        <Download class="h-4 w-4" />
                        Download
                    </a>
                </Button>
            </div>
        </DialogScrollContent>
    </Dialog>
</template>
