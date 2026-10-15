<script setup lang="ts">
import { ChevronLeft, ChevronRight, Globe } from 'lucide-vue-next';
import { computed, watch } from 'vue';

/**
 * A month calendar of open days and the times open on the chosen one.
 *
 * Slots arrive as UTC instants; everything on screen is in the visitor's
 * chosen zone, so a day here is their day, not the server's.
 */
const props = defineProps<{
    slots: string[];
    month: string;
    loading?: boolean;
}>();

const emit = defineEmits<{ 'update:month': [month: string] }>();

const timezone = defineModel<string>('timezone', { required: true });
const selected = defineModel<string | null>('selected', { default: null });
const selectedDay = defineModel<string | null>('day', { default: null });

const weekdays = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

const zones = computed<string[]>(() => {
    const supported = (
        Intl as unknown as { supportedValuesOf?: (key: string) => string[] }
    ).supportedValuesOf?.('timeZone');

    const list = supported ?? [timezone.value];

    return list.includes(timezone.value) ? list : [timezone.value, ...list];
});

/** 'YYYY-MM-DD' for an instant, as a calendar in the chosen zone reads it. */
const dayKey = (iso: string): string =>
    new Intl.DateTimeFormat('en-CA', {
        timeZone: timezone.value,
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
    }).format(new Date(iso));

const byDay = computed(() => {
    const days = new Map<string, string[]>();

    for (const iso of props.slots) {
        const key = dayKey(iso);
        days.set(key, [...(days.get(key) ?? []), iso]);
    }

    return days;
});

const monthLabel = computed(() => {
    const [year, month] = props.month.split('-').map(Number);

    return new Date(Date.UTC(year, month - 1, 15)).toLocaleDateString('en-US', {
        month: 'long',
        year: 'numeric',
        timeZone: 'UTC',
    });
});

/** The grid: leading blanks, then one cell per date of the month. */
const cells = computed(() => {
    const [year, month] = props.month.split('-').map(Number);
    const firstWeekday = new Date(Date.UTC(year, month - 1, 1)).getUTCDay();
    const length = new Date(Date.UTC(year, month, 0)).getUTCDate();

    return [
        ...Array.from({ length: firstWeekday }, () => null),
        ...Array.from({ length }, (_, index) => {
            const day = index + 1;
            const key = `${props.month}-${String(day).padStart(2, '0')}`;

            return { day, key, open: byDay.value.has(key) };
        }),
    ];
});

const thisMonth = computed(() => {
    const today = new Intl.DateTimeFormat('en-CA', {
        timeZone: timezone.value,
        year: 'numeric',
        month: '2-digit',
    }).format(new Date());

    return today.slice(0, 7);
});

const shiftMonth = (by: number) => {
    const [year, month] = props.month.split('-').map(Number);
    const next = new Date(Date.UTC(year, month - 1 + by, 1));

    emit(
        'update:month',
        `${next.getUTCFullYear()}-${String(next.getUTCMonth() + 1).padStart(2, '0')}`,
    );
};

const times = computed(() =>
    selectedDay.value ? (byDay.value.get(selectedDay.value) ?? []) : [],
);

const timeLabel = (iso: string): string =>
    new Date(iso).toLocaleTimeString('en-US', {
        timeZone: timezone.value,
        hour: 'numeric',
        minute: '2-digit',
    });

const dayHeading = computed(() => {
    if (!selectedDay.value) {
        return '';
    }

    const [year, month, day] = selectedDay.value.split('-').map(Number);

    return new Date(Date.UTC(year, month - 1, day, 12)).toLocaleDateString(
        'en-US',
        { weekday: 'long', month: 'long', day: 'numeric', timeZone: 'UTC' },
    );
});

/**
 * Keep the chosen day sensible as months and zones change: stay on it while
 * it still has times, otherwise land on the first open day of the month.
 */
watch(
    [byDay, () => props.month],
    () => {
        if (selectedDay.value && byDay.value.has(selectedDay.value)) {
            return;
        }

        selectedDay.value =
            [...byDay.value.keys()]
                .filter((key) => key.startsWith(props.month))
                .sort()[0] ?? null;

        if (selected.value && !props.slots.includes(selected.value)) {
            selected.value = null;
        }
    },
    { immediate: true },
);
</script>

<template>
    <div class="grid gap-8 md:grid-cols-[1fr_15rem]">
        <div>
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-black text-[#0b2545]">
                    {{ monthLabel }}
                </h3>
                <div class="flex gap-1">
                    <button
                        type="button"
                        class="rounded-full p-2 text-[#0b2545] transition hover:bg-[#edf7e8] disabled:opacity-30"
                        :disabled="month <= thisMonth || loading"
                        aria-label="Previous month"
                        @click="shiftMonth(-1)"
                    >
                        <ChevronLeft class="size-5" />
                    </button>
                    <button
                        type="button"
                        class="rounded-full p-2 text-[#0b2545] transition hover:bg-[#edf7e8] disabled:opacity-30"
                        :disabled="loading"
                        aria-label="Next month"
                        @click="shiftMonth(1)"
                    >
                        <ChevronRight class="size-5" />
                    </button>
                </div>
            </div>

            <div
                class="mt-4 grid grid-cols-7 gap-1 text-center text-xs font-bold tracking-wider text-[#7d8a9a] uppercase"
            >
                <span v-for="weekday in weekdays" :key="weekday">
                    {{ weekday }}
                </span>
            </div>

            <div
                class="mt-2 grid grid-cols-7 gap-1"
                :class="{ 'opacity-50': loading }"
            >
                <template v-for="(cell, index) in cells" :key="index">
                    <span v-if="cell === null" />
                    <button
                        v-else
                        type="button"
                        :disabled="!cell.open || loading"
                        class="aspect-square rounded-full text-sm font-bold transition"
                        :class="
                            cell.key === selectedDay
                                ? 'bg-[#0b2545] text-white'
                                : cell.open
                                  ? 'bg-[#edf7e8] text-[#0b2545] hover:bg-[#7bc043] hover:text-white'
                                  : 'cursor-default text-[#c3cad3]'
                        "
                        @click="selectedDay = cell.key"
                    >
                        {{ cell.day }}
                    </button>
                </template>
            </div>

            <label
                class="mt-6 flex items-center gap-2 text-sm text-[#4b6074]"
                for="booking-timezone"
            >
                <Globe class="size-4 shrink-0" />
                <select
                    id="booking-timezone"
                    v-model="timezone"
                    class="w-full rounded-md border border-[#dfe3da] bg-white px-2 py-1.5 text-sm text-[#0b2545]"
                >
                    <option v-for="zone in zones" :key="zone" :value="zone">
                        {{ zone.replace(/_/g, ' ') }}
                    </option>
                </select>
            </label>
        </div>

        <div>
            <p class="text-sm font-bold text-[#0b2545]">
                {{ dayHeading || 'Choose a day' }}
            </p>
            <p
                v-if="!loading && slots.length === 0"
                class="mt-3 text-sm text-[#4b6074]"
            >
                No open times this month. Try the next one.
            </p>
            <div class="mt-3 grid max-h-96 gap-2 overflow-y-auto pr-1">
                <button
                    v-for="time in times"
                    :key="time"
                    type="button"
                    class="rounded-md border px-4 py-2.5 text-sm font-bold transition"
                    :class="
                        time === selected
                            ? 'border-[#0b2545] bg-[#0b2545] text-white'
                            : 'border-[#7bc043] text-[#0b2545] hover:bg-[#edf7e8]'
                    "
                    @click="selected = time"
                >
                    {{ timeLabel(time) }}
                </button>
            </div>
        </div>
    </div>
</template>
