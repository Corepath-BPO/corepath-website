<script setup lang="ts">
import { Download, ExternalLink, FileText } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import { formatSize } from '@/lib/files';
import * as learningFiles from '@/routes/learning/files';
import type { LearningFile } from '@/types/learning';

const props = defineProps<{
    files: LearningFile[];
    materialSlug: string;
}>();

function url(file: LearningFile, download = false): string {
    return learningFiles.show.url([props.materialSlug, file.id], {
        query: download ? { download: 1 } : {},
    });
}
</script>

<template>
    <section class="space-y-2">
        <h2 class="text-sm font-semibold">Files</h2>
        <ul class="space-y-2">
            <li
                v-for="file in files"
                :key="file.id"
                class="flex items-center gap-3 rounded-md border p-3"
            >
                <FileText class="h-5 w-5 shrink-0 text-muted-foreground" />
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium">{{ file.name }}</p>
                    <p class="text-xs text-muted-foreground">
                        {{ formatSize(file.size) }}
                    </p>
                </div>
                <Button
                    v-if="file.preview !== 'none'"
                    variant="ghost"
                    size="sm"
                    as-child
                >
                    <a :href="url(file)" target="_blank" rel="noopener">
                        <ExternalLink class="h-4 w-4" />
                        Open
                    </a>
                </Button>
                <Button variant="outline" size="sm" as-child>
                    <a :href="url(file, true)">
                        <Download class="h-4 w-4" />
                        Download
                    </a>
                </Button>
            </li>
        </ul>
    </section>
</template>
