<script setup lang="ts">
import { computed } from 'vue';

/**
 * A hero headline with one word picked out in the brand green.
 *
 * The headlines are content -- some sit in config, one is edited by an admin
 * -- so the highlighted phrase travels with the text rather than being
 * hardcoded into a template.
 */
const props = withDefaults(
    defineProps<{
        text: string;
        /** The phrase to colour. Ignored when it is not in the headline. */
        highlight?: string | null;
    }>(),
    { highlight: null },
);

/** The headline split into before / highlight / after, or one plain part. */
const parts = computed(() => {
    const needle = props.highlight?.trim();

    if (!needle) {
        return { before: props.text, match: '', after: '' };
    }

    const at = props.text.indexOf(needle);

    if (at === -1) {
        return { before: props.text, match: '', after: '' };
    }

    return {
        before: props.text.slice(0, at),
        match: needle,
        after: props.text.slice(at + needle.length),
    };
});
</script>

<template>
    <span
        >{{ parts.before
        }}<span v-if="parts.match" class="text-[#7bc043]">{{
            parts.match
        }}</span
        >{{ parts.after }}</span
    >
</template>
