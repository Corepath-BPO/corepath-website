<script setup lang="ts">
import { reactive, watch } from 'vue';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

/**
 * Month picker plus typed day and year for a birthdate.
 *
 * A native date input opens on the current year, so reaching a birth year means
 * paging back several decades. The month is a list because nobody agrees on
 * whether 05/12 is May 12 or 12 May; the day and year are typed, which beats
 * scrolling a hundred years of options.
 *
 * Binds a Y-m-d string, the same shape the native input used.
 */
const props = withDefaults(
    defineProps<{
        modelValue: string | null;
        id?: string;
        disabled?: boolean;
        /** How far back a typed year may reach. */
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

const currentYear = new Date().getFullYear();
const earliestYear = currentYear - props.yearSpan;

type Parts = { year: string; month: string; day: string };

/**
 * Y-m-d split into parts. Tolerates the full ISO strings older records may
 * still carry by reading only the leading date.
 */
function split(value: string | null): Parts {
    const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(value ?? '');

    return match
        ? { year: match[1], month: match[2], day: match[3] }
        : { year: '', month: '', day: '' };
}

/**
 * What the three controls show, held here rather than derived from the prop.
 *
 * A half-filled date is not a date, so nothing is emitted until all three
 * parts are set -- and a component that rendered straight from the prop would
 * therefore throw away the first two picks as they were made, which is exactly
 * what it used to do.
 */
const parts = reactive<Parts>(split(props.modelValue));

const isComplete = (): boolean =>
    Boolean(parts.year && parts.month && parts.day);

// Follow a value set from outside -- a record loading in, or a form reset.
// An empty value arriving while the fields are half filled is this component's
// own emit coming back, and must not wipe what has been chosen so far.
watch(
    () => props.modelValue,
    (value) => {
        const next = split(value);

        if (!value) {
            if (isComplete()) {
                Object.assign(parts, next);
            }

            return;
        }

        if (
            next.year !== parts.year ||
            next.month !== parts.month ||
            next.day !== parts.day
        ) {
            Object.assign(parts, next);
        }
    },
);

/** Days in the chosen month, defaulting to a leap February so 29 survives. */
function daysInMonth(year: string, month: string): number {
    return month
        ? new Date(Number(year) || 2000, Number(month), 0).getDate()
        : 31;
}

/** Emit Y-m-d once all three parts hold a real date, and nothing until then. */
function publish(): void {
    const day = Number(parts.day);
    const year = Number(parts.year);
    const valid =
        parts.month !== '' &&
        day >= 1 &&
        day <= daysInMonth(parts.year, parts.month) &&
        parts.year.length === 4 &&
        year >= earliestYear &&
        year <= currentYear;

    emit(
        'update:modelValue',
        valid
            ? `${parts.year}-${parts.month}-${String(day).padStart(2, '0')}`
            : '',
    );
}

function onMonth(value: unknown): void {
    parts.month = String(value ?? '');
    clampDay();
    publish();
}

/** Digits only, and never longer than the field can hold. */
function onDigits(field: 'day' | 'year', event: Event): void {
    const input = event.target as HTMLInputElement;
    const cleaned = input.value
        .replace(/\D/g, '')
        .slice(0, field === 'day' ? 2 : 4);

    parts[field] = cleaned;
    // The input is bound one way, so a stripped character has to be written
    // back or the field keeps showing what was typed.
    input.value = cleaned;

    publish();
}

/**
 * Tidy up once the field is left: pad a single-digit day, and pull a day past
 * the end of its month back to the last one -- picking February after typing
 * 31 should not leave an impossible date on screen.
 */
function clampDay(): void {
    if (parts.day === '') {
        return;
    }

    const max = daysInMonth(parts.year, parts.month);
    const day = Math.min(Math.max(Number(parts.day), 1), max);

    parts.day = String(day).padStart(2, '0');
}

function onDayBlur(): void {
    clampDay();
    publish();
}
</script>

<template>
    <!--
        Sized to their content rather than stretched across the row: the three
        controls pinned edge to edge read as one field, and a full-width day box
        is far wider than the two digits it holds.
    -->
    <div class="flex flex-wrap items-center gap-3">
        <Select
            :model-value="parts.month"
            :disabled="disabled"
            @update:model-value="onMonth"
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

        <Input
            :value="parts.day"
            :disabled="disabled"
            class="w-20"
            inputmode="numeric"
            maxlength="2"
            placeholder="DD"
            aria-label="Birth day"
            @input="onDigits('day', $event)"
            @blur="onDayBlur"
        />

        <Input
            :value="parts.year"
            :disabled="disabled"
            class="w-24"
            inputmode="numeric"
            maxlength="4"
            placeholder="YYYY"
            aria-label="Birth year"
            @input="onDigits('year', $event)"
            @blur="publish"
        />
    </div>
</template>
