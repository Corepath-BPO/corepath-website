<script setup lang="ts">
import { computed } from 'vue';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

/**
 * Month/Day/Year selects for a birthdate.
 *
 * A native date input opens on the current year, so reaching a birth year means
 * paging back several decades. Three selects put the year one scroll away and
 * render identically on every browser, with no locale ambiguity over whether
 * 05/12 means May 12 or 12 May.
 *
 * Binds a Y-m-d string, the same shape the native input used.
 */
const props = withDefaults(
    defineProps<{
        modelValue: string | null;
        id?: string;
        disabled?: boolean;
        /** How far back the year list runs. */
        yearSpan?: number;
    }>(),
    { id: undefined, disabled: false, yearSpan: 100 },
);

const emit = defineEmits<{ 'update:modelValue': [value: string] }>();

const MONTHS = [
    'January',
    'February',
    'March',
    'April',
    'May',
    'June',
    'July',
    'August',
    'September',
    'October',
    'November',
    'December',
];

/**
 * Y-m-d split into parts. Tolerates the full ISO strings older records may
 * still carry by reading only the leading date.
 */
const parts = computed(() => {
    const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(props.modelValue ?? '');

    return match
        ? { year: match[1], month: match[2], day: match[3] }
        : { year: '', month: '', day: '' };
});

const currentYear = new Date().getFullYear();

const years = computed(() =>
    Array.from({ length: props.yearSpan + 1 }, (_, i) =>
        String(currentYear - i),
    ),
);

/**
 * Days in the selected month. Without a year yet, assume a leap year so
 * February 29 stays selectable; picking a non-leap year clamps it below.
 */
const dayCount = computed(() => {
    const month = Number(parts.value.month);

    if (!month) {
        return 31;
    }

    return new Date(Number(parts.value.year) || 2000, month, 0).getDate();
});

const days = computed(() =>
    Array.from({ length: dayCount.value }, (_, i) =>
        String(i + 1).padStart(2, '0'),
    ),
);

/**
 * Emits Y-m-d once all three are set, and an empty string until then, so a
 * half-filled date is never mistaken for a real one.
 */
function update(next: Partial<{ year: string; month: string; day: string }>) {
    const { year, month, day } = { ...parts.value, ...next };

    // Shortening the month can strand the day (March 31 -> February).
    const maxDay = month
        ? new Date(Number(year) || 2000, Number(month), 0).getDate()
        : 31;
    const safeDay =
        day && Number(day) > maxDay ? String(maxDay).padStart(2, '0') : day;

    emit(
        'update:modelValue',
        year && month && safeDay ? `${year}-${month}-${safeDay}` : '',
    );
}
</script>

<template>
    <!--
        Sized to their content rather than stretched across the row: three
        selects pinned edge to edge read as one control, and a full-width Day
        box is far wider than the two digits it holds.
    -->
    <div class="flex flex-wrap items-center gap-3">
        <Select
            :model-value="parts.month"
            :disabled="disabled"
            @update:model-value="update({ month: String($event ?? '') })"
        >
            <SelectTrigger :id="id" class="w-36" aria-label="Birth month">
                <SelectValue placeholder="Month" />
            </SelectTrigger>
            <SelectContent>
                <SelectItem
                    v-for="(name, index) in MONTHS"
                    :key="name"
                    :value="String(index + 1).padStart(2, '0')"
                >
                    {{ name }}
                </SelectItem>
            </SelectContent>
        </Select>

        <Select
            :model-value="parts.day"
            :disabled="disabled"
            @update:model-value="update({ day: String($event ?? '') })"
        >
            <SelectTrigger class="w-24" aria-label="Birth day">
                <SelectValue placeholder="Day" />
            </SelectTrigger>
            <SelectContent>
                <SelectItem v-for="day in days" :key="day" :value="day">
                    {{ Number(day) }}
                </SelectItem>
            </SelectContent>
        </Select>

        <Select
            :model-value="parts.year"
            :disabled="disabled"
            @update:model-value="update({ year: String($event ?? '') })"
        >
            <SelectTrigger class="w-28" aria-label="Birth year">
                <SelectValue placeholder="Year" />
            </SelectTrigger>
            <SelectContent>
                <SelectItem v-for="year in years" :key="year" :value="year">
                    {{ year }}
                </SelectItem>
            </SelectContent>
        </Select>
    </div>
</template>
