<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { Check, Play, Square } from 'lucide-vue-next';
import { computed } from 'vue';
import { Spinner } from '@/components/ui/spinner';
import { usePunch } from '@/composables/usePunch';
import * as timeClock from '@/routes/time-clock';

const page = usePage();

const status = computed(() => page.props.timeClock?.status ?? 'not_started');
const isClockedIn = computed(
    () => status.value === 'working' || status.value === 'on_break',
);

const { punching, punch } = usePunch();
</script>

<template>
    <!-- Completed for the day -->
    <span
        v-if="status === 'completed'"
        class="inline-flex items-center gap-1.5 rounded-full bg-sky-500/10 px-3 py-1.5 text-xs font-semibold text-sky-600"
        title="Shift complete for today"
    >
        <Check class="h-3.5 w-3.5" />
        Done
    </span>

    <!-- Clock out (currently working / on break) -->
    <button
        v-else-if="isClockedIn"
        type="button"
        class="inline-flex items-center gap-1.5 rounded-full bg-destructive/10 px-3 py-1.5 text-xs font-semibold text-destructive transition hover:bg-destructive/20 disabled:opacity-50"
        title="Punch out"
        :disabled="punching"
        @click="punch(timeClock.punchOut().url)"
    >
        <Spinner v-if="punching" class="size-3.5" />
        <Square v-else class="h-3.5 w-3.5 fill-current" />
        Punch Out
    </button>

    <!-- Clock in -->
    <button
        v-else
        type="button"
        class="inline-flex items-center gap-1.5 rounded-full bg-primary/10 px-3 py-1.5 text-xs font-semibold text-primary transition hover:bg-primary/20 disabled:opacity-50"
        title="Punch in"
        :disabled="punching"
        @click="punch(timeClock.punchIn().url)"
    >
        <Spinner v-if="punching" class="size-3.5" />
        <Play v-else class="h-3.5 w-3.5 fill-current" />
        Punch In
    </button>
</template>
