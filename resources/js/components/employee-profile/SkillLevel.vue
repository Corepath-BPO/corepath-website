<script setup lang="ts">
/**
 * A skill's 1-5 rating as dots. Renders nothing for an unrated skill rather
 * than five empty dots, which would read as "rated zero".
 */
defineProps<{ level: number | null }>();
</script>

<template>
    <span
        v-if="level"
        class="inline-flex shrink-0 gap-1"
        role="img"
        :aria-label="`Level ${level} of 5`"
    >
        <span
            v-for="dot in 5"
            :key="dot"
            class="size-2.5 rounded-full"
            :class="dot <= level ? 'bg-primary' : 'bg-muted-foreground/25'"
        />
    </span>
</template>
