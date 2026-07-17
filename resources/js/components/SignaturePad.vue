<script setup lang="ts">
import { Eraser } from 'lucide-vue-next';
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { Button } from '@/components/ui/button';

withDefaults(
    defineProps<{
        modelValue?: string | null;
        label?: string;
    }>(),
    { modelValue: null, label: 'Signature' },
);

const emit = defineEmits<{
    'update:modelValue': [value: string | null];
}>();

const canvas = ref<HTMLCanvasElement | null>(null);
const hasInk = ref(false);
let ctx: CanvasRenderingContext2D | null = null;
let drawing = false;
let lastX = 0;
let lastY = 0;

const prepareCanvas = () => {
    const el = canvas.value;

    if (!el) {
        return;
    }

    const ratio = window.devicePixelRatio || 1;
    const rect = el.getBoundingClientRect();
    el.width = rect.width * ratio;
    el.height = rect.height * ratio;

    ctx = el.getContext('2d');

    if (!ctx) {
        return;
    }

    ctx.scale(ratio, ratio);
    ctx.lineWidth = 2;
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';
    ctx.strokeStyle = '#111827';
};

const pointerPosition = (event: PointerEvent) => {
    const rect = canvas.value!.getBoundingClientRect();

    return { x: event.clientX - rect.left, y: event.clientY - rect.top };
};

const start = (event: PointerEvent) => {
    if (!ctx) {
        return;
    }

    drawing = true;
    canvas.value!.setPointerCapture(event.pointerId);
    const { x, y } = pointerPosition(event);
    lastX = x;
    lastY = y;
};

const move = (event: PointerEvent) => {
    if (!drawing || !ctx) {
        return;
    }

    const { x, y } = pointerPosition(event);
    ctx.beginPath();
    ctx.moveTo(lastX, lastY);
    ctx.lineTo(x, y);
    ctx.stroke();
    lastX = x;
    lastY = y;
    hasInk.value = true;
};

const end = () => {
    if (!drawing) {
        return;
    }

    drawing = false;

    if (hasInk.value && canvas.value) {
        emit('update:modelValue', canvas.value.toDataURL('image/png'));
    }
};

const clear = () => {
    if (!ctx || !canvas.value) {
        return;
    }

    const rect = canvas.value.getBoundingClientRect();
    ctx.clearRect(0, 0, rect.width, rect.height);
    hasInk.value = false;
    emit('update:modelValue', null);
};

onMounted(prepareCanvas);
onBeforeUnmount(() => {
    ctx = null;
});
</script>

<template>
    <div class="space-y-2">
        <div class="flex items-center justify-between">
            <span class="text-sm font-medium">{{ label }}</span>
            <Button
                type="button"
                variant="ghost"
                size="sm"
                :disabled="!hasInk"
                @click="clear"
            >
                <Eraser class="h-4 w-4" />
                Clear
            </Button>
        </div>
        <canvas
            ref="canvas"
            class="h-40 w-full touch-none rounded-md border border-input bg-white"
            @pointerdown="start"
            @pointermove="move"
            @pointerup="end"
            @pointerleave="end"
        ></canvas>
        <p class="text-xs text-muted-foreground">
            Draw your signature in the box above.
        </p>
    </div>
</template>
