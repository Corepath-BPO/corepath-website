<script setup lang="ts">
import { Play } from 'lucide-vue-next';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { usePunch } from '@/composables/usePunch';
import { useServerClock } from '@/composables/useServerClock';
import { breakStyles } from '@/lib/breakStyles';

const props = defineProps<{
    startedAt: number;
    allowedMinutes: number;
    /** "Meal break", "Morning Break" — which break is running. */
    label: string;
    /** Where ending this break is posted. */
    endUrl: string;
    isMeal?: boolean;
}>();

const { now } = useServerClock();
const { punching, punch } = usePunch();

const style = computed(() => breakStyles[props.isMeal ? 'meal' : 'coffee']);

const allowedMs = computed(() => props.allowedMinutes * 60_000);
const elapsedMs = computed(() =>
    Math.max(0, now.value.getTime() - props.startedAt),
);
const remainingMs = computed(() => allowedMs.value - elapsedMs.value);
const isOver = computed(() => remainingMs.value < 0);
const isEndingSoon = computed(
    () => !isOver.value && remainingMs.value <= 5 * 60_000,
);

/** Share of the break used, capped at full, for the progress bar. */
const progress = computed(() =>
    allowedMs.value > 0 ? Math.min(1, elapsedMs.value / allowedMs.value) : 1,
);

const formatDuration = (ms: number): string => {
    const totalSeconds = Math.floor(Math.abs(ms) / 1000);
    const hours = Math.floor(totalSeconds / 3600);
    const minutes = Math.floor((totalSeconds % 3600) / 60);
    const seconds = String(totalSeconds % 60).padStart(2, '0');

    return hours > 0
        ? `${hours}:${String(minutes).padStart(2, '0')}:${seconds}`
        : `${minutes}:${seconds}`;
};

const tone = computed(() => {
    if (isOver.value) {
        return {
            text: 'text-destructive',
            bar: 'bg-destructive',
            border: 'border-destructive/40',
        };
    }

    if (isEndingSoon.value) {
        return {
            text: 'text-amber-600',
            bar: 'bg-amber-500',
            border: 'border-amber-500/40',
        };
    }

    return {
        text: 'text-foreground',
        bar: 'bg-primary',
        border: 'border-sidebar-border/70',
    };
});
</script>

<template>
    <div
        class="fixed right-4 bottom-24 z-40 w-64 overflow-hidden rounded-xl border bg-card shadow-lg md:right-6 md:bottom-6"
        :class="tone.border"
        role="timer"
        aria-live="off"
    >
        <div class="flex items-center gap-3 p-3">
            <div
                class="flex size-9 shrink-0 items-center justify-center rounded-full"
                :class="style.badge"
            >
                <component :is="style.icon" class="size-4" />
            </div>
            <div class="min-w-0 flex-1">
                <p
                    class="text-[11px] font-bold tracking-wider text-muted-foreground uppercase"
                >
                    {{ isOver ? `${label} over by` : `${label} left` }}
                </p>
                <p
                    class="font-mono text-xl leading-tight font-black tabular-nums"
                    :class="tone.text"
                >
                    {{ isOver ? '+' : '' }}{{ formatDuration(remainingMs) }}
                </p>
            </div>
            <Button
                size="sm"
                :disabled="punching"
                :title="`End ${label.toLowerCase()}`"
                @click="punch(endUrl)"
            >
                <Spinner v-if="punching" />
                <Play v-else class="size-4" />
                End
            </Button>
        </div>
        <div class="h-1 w-full bg-muted">
            <div
                class="h-full transition-[width] duration-1000 ease-linear"
                :class="tone.bar"
                :style="{ width: `${progress * 100}%` }"
            />
        </div>
    </div>
</template>
