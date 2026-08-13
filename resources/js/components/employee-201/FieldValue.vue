<script setup lang="ts">
import { computed } from 'vue';

/**
 * A saved field as plain text, for a section that is not being edited.
 *
 * The alternative -- the live control left disabled -- reads as a form waiting
 * to be filled in, and a disabled Select shows nothing at all for a value it has
 * no open list to look the label up in. This is the same treatment the
 * repeating sections already give their rows.
 */
type Option = { value: string; label: string };

const props = withDefaults(
    defineProps<{
        value: unknown;
        type?: string;
        options?: Option[];
    }>(),
    { type: undefined, options: undefined },
);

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

const EMPTY = '—';

/**
 * "May 12, 1990" read straight off a Y-m-d string. Handing it to Date first
 * would read it as UTC midnight, which is the day before for anyone west of
 * Greenwich.
 */
function formatDate(value: string): string {
    const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(value);
    const month = match ? MONTHS[Number(match[2]) - 1] : undefined;

    return match && month ? `${month} ${Number(match[3])}, ${match[1]}` : value;
}

const display = computed<string>(() => {
    if (props.type === 'select') {
        return (
            props.options?.find((option) => option.value === props.value)
                ?.label ?? EMPTY
        );
    }

    if (
        props.value === null ||
        props.value === undefined ||
        props.value === ''
    ) {
        return EMPTY;
    }

    if (props.type === 'birthdate' || props.type === 'date') {
        return formatDate(String(props.value));
    }

    return String(props.value);
});
</script>

<template>
    <!-- Kept the height of the input it stands in for, so nothing shifts on edit. -->
    <p
        class="flex min-h-9 items-center py-1 text-sm break-words"
        :class="display === EMPTY ? 'text-muted-foreground' : ''"
    >
        {{ display }}
    </p>
</template>
