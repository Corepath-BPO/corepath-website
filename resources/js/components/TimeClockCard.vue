<script setup lang="ts">
import { Clock, LogIn, LogOut } from 'lucide-vue-next';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { usePunch } from '@/composables/usePunch';
import { useServerClock } from '@/composables/useServerClock';
import { breakStyles } from '@/lib/breakStyles';
import * as timeClock from '@/routes/time-clock';
import * as restBreakRoutes from '@/routes/time-clock/rest-break';
import type { RestBreakOption } from '@/types/attendance';

type TimeClockStatus = 'not_started' | 'working' | 'on_break' | 'completed';

const props = withDefaults(
    defineProps<{
        today: {
            status: TimeClockStatus;
            clock_in_at: string | null;
            meal_break: string | null;
            clock_out_at: string | null;
            worked_minutes: number | null;
            rest_breaks: RestBreakOption[];
        };
        compact?: boolean;
    }>(),
    { compact: false },
);

const { now, timeZone } = useServerClock();

const clockTime = computed(() =>
    now.value.toLocaleTimeString('en-US', {
        hour: 'numeric',
        minute: '2-digit',
        second: '2-digit',
        timeZone: timeZone.value,
    }),
);
const clockDate = computed(() =>
    now.value.toLocaleDateString('en-US', {
        weekday: 'long',
        month: 'long',
        day: 'numeric',
        year: 'numeric',
        timeZone: timeZone.value,
    }),
);

/** The rest break running now; null on a meal break or while working. */
const activeRestBreak = computed(
    () => props.today.rest_breaks.find((rest) => rest.active) ?? null,
);

/**
 * The breaks that can be started now, in the order a day usually runs. The
 * morning break gives way to the afternoon one when the meal break ends.
 */
const availableBreaks = computed(() => {
    const [morning, afternoon] = props.today.rest_breaks.map((rest) => ({
        key: rest.key,
        label: rest.label,
        hint: `Coffee break · ${rest.allowed_minutes} min, paid`,
        style: breakStyles.coffee,
        url: restBreakRoutes.start(rest.key).url,
        available: rest.span === null && rest.offered,
    }));

    return [
        morning,
        {
            key: 'meal',
            label: 'Meal Break',
            hint: 'Meal · unpaid',
            style: breakStyles.meal,
            url: timeClock.breakStart().url,
            available: props.today.meal_break === null,
        },
        afternoon,
    ].filter((option) => option.available);
});

/** The shift so far, in the order of the day. */
const shiftTimes = computed(() => {
    const [morning, afternoon] = props.today.rest_breaks.map((rest) => ({
        label: rest.label,
        time: rest.span,
    }));

    return [
        { label: 'Clock In', time: props.today.clock_in_at },
        morning,
        { label: 'Meal Break', time: props.today.meal_break },
        afternoon,
        { label: 'Clock Out', time: props.today.clock_out_at },
    ];
});

const statusMeta = computed(() => {
    switch (props.today.status) {
        case 'working':
            return {
                label: 'On the clock',
                tone: 'text-emerald-600 bg-emerald-500/10',
            };
        case 'on_break':
            return {
                label: activeRestBreak.value
                    ? `On ${activeRestBreak.value.label.toLowerCase()}`
                    : 'On meal break',
                tone: breakStyles[activeRestBreak.value ? 'coffee' : 'meal']
                    .badge,
            };
        case 'completed':
            return {
                label: 'Shift complete',
                tone: 'text-sky-600 bg-sky-500/10',
            };
        default:
            return {
                label: 'Not started',
                tone: 'text-muted-foreground bg-muted',
            };
    }
});

const { punching, punch } = usePunch();

const formatHours = (minutes: number | null) => {
    if (!minutes) {
        return '—';
    }

    const h = Math.floor(minutes / 60);
    const m = minutes % 60;

    return `${h}h ${m}m`;
};
</script>

<template>
    <div
        class="rounded-xl border border-sidebar-border/70 bg-card dark:border-sidebar-border"
        :class="compact ? 'p-5' : 'p-6'"
    >
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="flex items-center gap-2">
                <Clock class="h-5 w-5 text-primary" />
                <h2 class="text-lg font-bold tracking-tight">Time Clock</h2>
            </div>
            <span
                :class="[
                    'rounded-full px-3 py-1 text-xs font-semibold',
                    statusMeta.tone,
                ]"
            >
                {{ statusMeta.label }}
            </span>
        </div>

        <div class="text-center" :class="compact ? 'mt-3' : 'mt-6'">
            <p
                class="font-mono font-black tracking-tight"
                :class="compact ? 'text-3xl' : 'text-5xl'"
            >
                {{ clockTime }}
            </p>
            <p class="mt-1 text-sm text-muted-foreground">{{ clockDate }}</p>
        </div>

        <div
            class="flex flex-wrap justify-center gap-3"
            :class="compact ? 'mt-4' : 'mt-6'"
        >
            <Button
                v-if="today.status === 'not_started'"
                size="lg"
                :disabled="punching"
                @click="punch(timeClock.punchIn().url)"
            >
                <Spinner v-if="punching" />
                <LogIn v-else class="h-4 w-4" />
                Punch In
            </Button>

            <template v-else-if="today.status === 'working'">
                <!-- Rest breaks are optional: leaving one unpressed is opting out. -->
                <Button
                    v-for="option in availableBreaks"
                    :key="option.key"
                    size="lg"
                    variant="outline"
                    class="h-auto py-2"
                    :class="option.style.button"
                    :disabled="punching"
                    @click="punch(option.url)"
                >
                    <Spinner v-if="punching" class="size-5" />
                    <component :is="option.style.icon" v-else class="size-5" />
                    <span class="text-left leading-tight">
                        <span class="block">Start {{ option.label }}</span>
                        <span class="block text-xs font-normal">
                            {{ option.hint }}
                        </span>
                    </span>
                </Button>
                <Button
                    size="lg"
                    variant="destructive"
                    class="h-auto min-h-10"
                    :disabled="punching"
                    @click="punch(timeClock.punchOut().url)"
                >
                    <Spinner v-if="punching" />
                    <LogOut v-else class="h-4 w-4" />
                    Punch Out
                </Button>
            </template>

            <Button
                v-else-if="activeRestBreak"
                size="lg"
                variant="outline"
                :class="breakStyles.coffee.button"
                :disabled="punching"
                @click="punch(restBreakRoutes.end(activeRestBreak.key).url)"
            >
                <Spinner v-if="punching" />
                <component
                    :is="breakStyles.coffee.icon"
                    v-else
                    class="h-4 w-4"
                />
                End {{ activeRestBreak.label }}
            </Button>

            <Button
                v-else-if="today.status === 'on_break'"
                size="lg"
                variant="outline"
                :class="breakStyles.meal.button"
                :disabled="punching"
                @click="punch(timeClock.breakEnd().url)"
            >
                <Spinner v-if="punching" />
                <component :is="breakStyles.meal.icon" v-else class="h-4 w-4" />
                End Meal Break
            </Button>

            <p v-else class="text-sm font-medium text-muted-foreground">
                You worked
                <span class="font-bold text-foreground">{{
                    formatHours(today.worked_minutes)
                }}</span>
                today. Enjoy your evening!
            </p>
        </div>

        <div
            class="grid grid-cols-2 gap-3 border-t border-sidebar-border/60 sm:grid-cols-5"
            :class="compact ? 'mt-4 pt-4' : 'mt-6 pt-5'"
        >
            <div v-for="punched in shiftTimes" :key="punched.label">
                <p
                    class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                >
                    {{ punched.label }}
                </p>
                <p class="mt-1 text-sm font-semibold">
                    {{ punched.time ?? '—' }}
                </p>
            </div>
        </div>
    </div>
</template>
