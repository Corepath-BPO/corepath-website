<script setup lang="ts">
import { ExternalLink } from 'lucide-vue-next';
import type { LearningLink } from '@/types/learning';

defineProps<{ links: LearningLink[] }>();
</script>

<template>
    <section class="space-y-2">
        <h2 class="text-sm font-semibold">Links</h2>
        <ul class="space-y-2">
            <li v-for="link in links" :key="link.url">
                <a
                    :href="link.url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="flex items-center gap-3 rounded-md border p-3 transition-colors hover:bg-muted/50"
                >
                    <ExternalLink
                        class="h-5 w-5 shrink-0 text-muted-foreground"
                    />
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-medium">
                            {{ link.label }}
                        </span>
                        <span class="block text-xs text-muted-foreground">
                            {{ link.domain }}
                        </span>
                    </span>
                </a>
            </li>
        </ul>
    </section>
</template>
