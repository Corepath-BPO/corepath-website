<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight } from 'lucide-vue-next';
import { Card } from '@/components/ui/card';

/**
 * One figure on the HR dashboard: a title, how it was worked out, the chart,
 * and the way through to the records behind it.
 *
 * The link is part of the card rather than left to the chart, because not
 * every chart has a clickable part -- a trend line has no slice to press --
 * and every figure has to be openable the same way or the ones that are not
 * read as broken.
 */
defineProps<{
    title: string;
    hint: string;
    /** Where "View data" goes. Omitted for a card with nothing behind it. */
    href?: string | null;
}>();
</script>

<template>
    <Card class="gap-0 p-5">
        <div class="mb-4 flex items-start justify-between gap-3">
            <div class="min-w-0">
                <h3 class="text-sm font-semibold">{{ title }}</h3>
                <p class="mt-0.5 text-xs text-muted-foreground">{{ hint }}</p>
            </div>
            <Link
                v-if="href"
                :href="href"
                class="flex shrink-0 items-center gap-1 text-xs font-medium text-primary underline-offset-4 hover:underline"
            >
                View data
                <ArrowRight class="h-3 w-3" />
            </Link>
        </div>

        <slot />

        <slot name="footnote" />
    </Card>
</template>
