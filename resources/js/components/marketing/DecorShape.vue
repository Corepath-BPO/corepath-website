<script setup lang="ts">
import { onMounted, ref } from 'vue';

withDefaults(
    defineProps<{
        variant: 'dots' | 'rings' | 'plus' | 'blob' | 'wave' | 'diagonal';
        color?: string;
    }>(),
    {
        color: 'currentColor',
    },
);

const mounted = ref(false);

onMounted(() => {
    requestAnimationFrame(() => {
        mounted.value = true;
    });
});
</script>

<template>
    <span class="block" aria-hidden="true">
        <!-- Dot grid -->
        <svg
            v-if="mounted && variant === 'dots'"
            viewBox="0 0 120 120"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
            class="block h-full w-full"
        >
            <g :fill="color">
                <template v-for="row in 6" :key="row">
                    <template v-for="col in 6" :key="col">
                        <circle
                            :cx="10 + (col - 1) * 20"
                            :cy="10 + (row - 1) * 20"
                            r="2.4"
                        />
                    </template>
                </template>
            </g>
        </svg>

        <!-- Concentric rings (offset) -->
        <svg
            v-else-if="mounted && variant === 'rings'"
            viewBox="0 0 160 160"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
            class="block h-full w-full"
        >
            <g :stroke="color" stroke-width="1.5" fill="none">
                <circle cx="80" cy="80" r="76" />
                <circle cx="80" cy="80" r="58" />
                <circle cx="80" cy="80" r="40" />
                <circle cx="80" cy="80" r="22" />
            </g>
        </svg>

        <!-- Plus sign cluster -->
        <svg
            v-else-if="mounted && variant === 'plus'"
            viewBox="0 0 120 120"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
            class="block h-full w-full"
        >
            <g :stroke="color" stroke-width="2" stroke-linecap="round">
                <line x1="20" y1="14" x2="20" y2="34" />
                <line x1="10" y1="24" x2="30" y2="24" />
                <line x1="92" y1="44" x2="92" y2="60" />
                <line x1="84" y1="52" x2="100" y2="52" />
                <line x1="55" y1="80" x2="55" y2="96" />
                <line x1="47" y1="88" x2="63" y2="88" />
                <line x1="100" y1="100" x2="100" y2="112" />
                <line x1="94" y1="106" x2="106" y2="106" />
                <line x1="14" y1="78" x2="14" y2="92" />
                <line x1="7" y1="85" x2="21" y2="85" />
            </g>
        </svg>

        <!-- Soft blob -->
        <svg
            v-else-if="mounted && variant === 'blob'"
            viewBox="0 0 200 200"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
            class="block h-full w-full"
        >
            <path
                :fill="color"
                d="M44.6,-58.9C57.3,-49.4,66.4,-34.4,69.7,-18.5C72.9,-2.5,70.2,14.4,62.3,28.4C54.3,42.4,41.1,53.7,26.1,60.6C11.1,67.5,-5.7,70.1,-21.5,66.2C-37.3,62.4,-52,52.1,-60.6,38.1C-69.2,24.1,-71.6,6.5,-68.6,-9.7C-65.6,-25.9,-57.1,-40.7,-44.6,-50.4C-32,-60.1,-16,-64.7,0.3,-65.1C16.6,-65.6,33.1,-61.9,44.6,-58.9Z"
                transform="translate(100 100)"
            />
        </svg>

        <!-- Wavy line -->
        <svg
            v-else-if="mounted && variant === 'wave'"
            viewBox="0 0 240 60"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
            class="block h-full w-full"
        >
            <path
                d="M0 30 Q 30 0, 60 30 T 120 30 T 180 30 T 240 30"
                :stroke="color"
                stroke-width="2"
                fill="none"
                stroke-linecap="round"
            />
        </svg>

        <!-- Diagonal stripes -->
        <svg
            v-else-if="mounted"
            viewBox="0 0 120 120"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
            class="block h-full w-full"
        >
            <g :stroke="color" stroke-width="2" stroke-linecap="round">
                <line x1="0" y1="100" x2="100" y2="0" />
                <line x1="20" y1="120" x2="120" y2="20" />
                <line x1="40" y1="120" x2="120" y2="40" />
                <line x1="60" y1="120" x2="120" y2="60" />
                <line x1="80" y1="120" x2="120" y2="80" />
            </g>
        </svg>
    </span>
</template>
