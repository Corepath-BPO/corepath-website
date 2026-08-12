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
 * A month list with a typed day and year.
 *
 * The month is a list because nobody agrees on whether 05/12 is May 12 or
 * 12 May. The day and year are ordinary number boxes -- nothing is filtered or
 * rewritten as you type, which is what made this fight the on-screen keyboard.
 *
 * Binds a Y-m-d string.
 */
const props = withDefaults(
    defineProps<{
        modelValue: string | null;
        id?: string;
        disabled?: boolean;
    }>(),
    { id: undefined, disabled: false },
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

type Parts = { year: string; month: string; day: string };

/**
 * Y-m-d split into parts. Tolerates the full ISO strings older records may
 * still carry by reading only the leading date.
 */
function split(value: string | null): Parts {
    const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(value ?? '');

    return match
        ? { year: match[1], month: match[2], day: String(Number(match[3])) }
        : { year: '', month: '', day: '' };
}

/**
 * What the three controls show, held here rather than read back off the bound
 * value. A half-filled date is not a date and nothing is emitted for one, so a
 * component that rendered from the prop would throw away each part as it was
 * entered -- which is what it used to do.
 */
const parts = reactive<Parts>(split(props.modelValue));

// Follow a value set from outside: a record loading in, or a form reset. An
// empty value arriving mid-entry is this component's own emit coming back and
// must not wipe what has been typed so far.
watch(
    () => props.modelValue,
    (value) => {
        if (!value) {
            if (parts.year && parts.month && parts.day) {
                Object.assign(parts, split(null));
            }

            return;
        }

        const next = split(value);

        if (
            next.year !== parts.year ||
            next.month !== parts.month ||
            Number(next.day) !== Number(parts.day)
        ) {
            Object.assign(parts, next);
        }
    },
);

/**
 * Emit Y-m-d once the three parts describe a real date, and an empty string
 * until then. February 31 is checked rather than corrected: the date is left
 * exactly as typed, it simply is not saved as one.
 */
watch(parts, () => {
    const year = Number(parts.year);
    const month = Number(parts.month);
    const day = Number(parts.day);

    const real =
        String(parts.year).length === 4 &&
        year <= currentYear &&
        month >= 1 &&
        day >= 1 &&
        new Date(year, month - 1, day).getDate() === day;

    emit(
        'update:modelValue',
        real
            ? `${year}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`
            : '',
    );
});
</script>

<template>
    <!--
        Sized to their content: the three sit together as one field, and a
        full-width day box is far wider than the two digits it holds.
    -->
    <div class="flex flex-wrap items-center gap-3">
        <Select v-model="parts.month" :disabled="disabled">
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
            v-model="parts.day"
            :disabled="disabled"
            type="number"
            class="w-20"
            placeholder="Day"
            aria-label="Birth day"
        />

        <Input
            v-model="parts.year"
            :disabled="disabled"
            type="number"
            class="w-28"
            placeholder="Year"
            aria-label="Birth year"
        />
    </div>
</template>
