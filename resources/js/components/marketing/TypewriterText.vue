<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue';

const props = withDefaults(
    defineProps<{
        words: string[];
        typeSpeed?: number;
        deleteSpeed?: number;
        holdMs?: number;
    }>(),
    {
        typeSpeed: 90,
        deleteSpeed: 45,
        holdMs: 1800,
    },
);

const display = ref(props.words[0] ?? '');
const mounted = ref(false);
let timer: ReturnType<typeof setTimeout> | null = null;

onMounted(() => {
    const reduceMotion = window.matchMedia(
        '(prefers-reduced-motion: reduce)',
    ).matches;

    mounted.value = true;

    if (reduceMotion || props.words.length === 0) {
        display.value = props.words[0] ?? '';

        return;
    }

    display.value = '';

    let wordIndex = 0;
    let charIndex = 0;
    let deleting = false;

    const tick = () => {
        const word = props.words[wordIndex];

        if (!deleting) {
            charIndex += 1;
            display.value = word.slice(0, charIndex);

            if (charIndex === word.length) {
                deleting = true;
                timer = setTimeout(tick, props.holdMs);

                return;
            }

            timer = setTimeout(tick, props.typeSpeed);
        } else {
            charIndex -= 1;
            display.value = word.slice(0, charIndex);

            if (charIndex === 0) {
                deleting = false;
                wordIndex = (wordIndex + 1) % props.words.length;
                timer = setTimeout(tick, 250);

                return;
            }

            timer = setTimeout(tick, props.deleteSpeed);
        }
    };

    timer = setTimeout(tick, 500);
});

onUnmounted(() => {
    if (timer) {
        clearTimeout(timer);
    }
});
</script>

<template>
    <span class="inline-flex items-baseline">
        <span>{{ display }}</span>
        <span v-if="mounted" class="mk-caret" aria-hidden="true"></span>
    </span>
</template>
