<script setup lang="ts">
import type { Component } from 'vue';

/**
 * The house empty state: a circled icon, a line saying what is missing, an
 * optional sentence of context, and an optional way to fix it.
 *
 * The markup was copy-pasted across two dozen admin screens before this
 * existed, which is how three of them ended up as a bare line of grey text.
 */
withDefaults(
    defineProps<{
        icon?: Component | null;
        title: string;
        description?: string | null;
        /** Tightens the padding for a state inside a card rather than a page. */
        compact?: boolean;
    }>(),
    { icon: null, description: null, compact: false },
);
</script>

<template>
    <div
        :class="[
            'flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-sidebar-border/70 bg-card text-center dark:border-sidebar-border',
            compact ? 'py-12' : 'py-20',
        ]"
    >
        <div
            v-if="icon"
            class="grid h-12 w-12 place-items-center rounded-full bg-primary/10 text-primary"
        >
            <component :is="icon" class="h-5 w-5" />
        </div>

        <p class="text-sm font-medium">{{ title }}</p>

        <p
            v-if="description || $slots.description"
            class="max-w-sm text-xs text-muted-foreground"
        >
            <slot name="description">{{ description }}</slot>
        </p>

        <div v-if="$slots.default" class="mt-2 flex flex-wrap gap-2">
            <slot />
        </div>
    </div>
</template>
