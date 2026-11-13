<script setup lang="ts">
import { computed } from 'vue';

/**
 * A photo served as AVIF, then WebP, then the original JPEG.
 *
 * Every marketing photo at the root of public/ ships with .avif and .webp
 * siblings beside the .jpg (tests/Feature/PublicImageVariantsTest.php keeps
 * that true). The browser takes the first <source> it can decode, so modern
 * browsers download a fraction of the JPEG's bytes and anything older still
 * gets the JPEG.
 *
 * Anything else -- uploads under /storage, Unsplash URLs -- has no siblings,
 * and a <source> pointing at a missing file renders a broken image rather
 * than falling through, so those get a plain <img>.
 *
 * Attributes (class, style, alt, loading...) land on the <img>; the <picture>
 * is display: contents so sizing and positioning classes behave exactly as
 * they would on a bare <img>.
 */
defineOptions({ inheritAttrs: false });

const props = defineProps<{
    src: string;
}>();

/** Root-level public JPEGs, the only images with generated siblings. */
const optimizable = /^\/[\w-]+\.jpe?g$/i;

const base = computed(() =>
    optimizable.test(props.src) ? props.src.replace(/\.jpe?g$/i, '') : null,
);
</script>

<template>
    <picture class="contents">
        <template v-if="base">
            <source :srcset="`${base}.avif`" type="image/avif" />
            <source :srcset="`${base}.webp`" type="image/webp" />
        </template>
        <img :src="src" v-bind="$attrs" />
    </picture>
</template>
