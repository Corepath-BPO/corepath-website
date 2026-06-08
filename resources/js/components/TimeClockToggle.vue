<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Check, Play, Square } from 'lucide-vue-next';
import { computed } from 'vue';
import * as timeClock from '@/routes/time-clock';

const page = usePage();

const status = computed(() => page.props.timeClock?.status ?? 'not_started');
const isClockedIn = computed(
    () => status.value === 'working' || status.value === 'on_break',
);

const punch = (url: string) => {
    router.post(url, {}, { preserveScroll: true });
};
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
        class="inline-flex items-center gap-1.5 rounded-full bg-destructive/10 px-3 py-1.5 text-xs font-semibold text-destructive transition hover:bg-destructive/20"
        title="Punch out"
        @click="punch(timeClock.punchOut().url)"
    >
        <Square class="h-3.5 w-3.5 fill-current" />
        Punch Out
    </button>

    <!-- Clock in -->
    <button
        v-else
        type="button"
        class="inline-flex items-center gap-1.5 rounded-full bg-primary/10 px-3 py-1.5 text-xs font-semibold text-primary transition hover:bg-primary/20"
        title="Punch in"
        @click="punch(timeClock.punchIn().url)"
    >
        <Play class="h-3.5 w-3.5 fill-current" />
        Punch In
    </button>
</template>
