<script setup lang="ts">
import { useElementSize } from '@vueuse/core';
import { computed, ref } from 'vue';

const props = withDefaults(
    defineProps<{
        src?: string;
        title: string;
        /**
         * The width the document is laid out at before it is scaled to fit.
         * A PDF page and an email table are both built for a desktop column,
         * so they are given one and shrunk, rather than handed a phone's 390
         * pixels and cropped.
         */
        frameWidth?: number;
    }>(),
    { frameWidth: 800 },
);

const frame = ref<HTMLElement | null>(null);
const { width, height } = useElementSize(frame);

/**
 * A phone's PDF viewer ignores `#view=FitH` and lays the page out at its
 * natural width regardless, so the reader ends up dragging sideways to finish
 * a line. The frame therefore does the fitting itself: the iframe is rendered
 * at `frameWidth` and scaled down by however much the screen is short of it.
 *
 * On a screen with the room to spare the iframe is simply its full size and
 * the scale is 1, so nothing is resampled where nothing needs to be.
 */
const renderWidth = computed(() => Math.max(width.value, props.frameWidth));

const scale = computed(() =>
    width.value > 0 ? width.value / renderWidth.value : 1,
);

/**
 * Scaling shrinks the rendered height too, so the iframe is laid out taller by
 * the same factor to come back out at exactly the height the frame was given.
 */
const frameStyle = computed(() => ({
    width: `${renderWidth.value}px`,
    height: `${height.value / scale.value}px`,
    transform: `scale(${scale.value})`,
    transformOrigin: 'top left',
}));
</script>

<template>
    <div ref="frame" class="relative overflow-hidden">
        <iframe
            :src="src"
            :title="title"
            class="absolute top-0 left-0 border-0"
            :style="frameStyle"
        ></iframe>
    </div>
</template>
