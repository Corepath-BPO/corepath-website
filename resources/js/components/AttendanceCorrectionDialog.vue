<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import * as attendanceRequests from '@/routes/attendance-requests';
import type { CorrectableShift } from '@/types/attendance';

const props = defineProps<{
    open: boolean;
    /**
     * The shift being corrected, as it currently stands. Null means the day
     * was never punched at all — a missed punch-in leaves nothing to point
     * at, so the employee names the date instead.
     */
    shift: CorrectableShift | null;
    /** Prefilled date when there is no shift to correct. Today, normally. */
    defaultDate: string;
}>();

const emit = defineEmits<{ 'update:open': [boolean] }>();

const form = useForm({
    time_entry_id: null as number | null,
    work_date: props.defaultDate,
    clock_in: '',
    meal_break_start: '',
    meal_break_end: '',
    clock_out: '',
    clock_in_date: '',
    meal_break_start_date: '',
    meal_break_end_date: '',
    clock_out_date: '',
    morning_break_start: '',
    morning_break_start_date: '',
    morning_break_end: '',
    morning_break_end_date: '',
    afternoon_break_start: '',
    afternoon_break_start_date: '',
    afternoon_break_end: '',
    afternoon_break_end_date: '',
    reason: '',
});

/** A Y-m-d date moved by a number of days, or '' for no date. */
const addDays = (value: string, days: number): string => {
    if (!value) {
        return '';
    }

    const date = new Date(`${value}T00:00:00`);
    date.setDate(date.getDate() + days);

    return [
        date.getFullYear(),
        String(date.getMonth() + 1).padStart(2, '0'),
        String(date.getDate()).padStart(2, '0'),
    ].join('-');
};

/** The morning after the date worked: the latest day a punch may fall on. */
const nextDay = computed(() => addDays(form.work_date, 1));

/** Changing the date worked asks for the recorded shift to be moved. */
const movesShift = computed(
    () => props.shift !== null && form.work_date !== props.shift.work_date,
);

const restBreakKeys = [
    'morning_break_start',
    'morning_break_end',
    'afternoon_break_start',
    'afternoon_break_end',
] as const;

/** Every punch dated to the date worked, for a day with no shift on it. */
const datePunchesTo = (date: string) => {
    form.clock_in_date = date;
    form.meal_break_start_date = date;
    form.meal_break_end_date = date;
    form.clock_out_date = date;

    for (const key of restBreakKeys) {
        form[`${key}_date`] = date;
    }
};

/** The date worked the punch dates were last set against. */
let datedFrom = '';

const punchDateKeys = [
    'clock_in_date',
    'meal_break_start_date',
    'meal_break_end_date',
    'clock_out_date',
    'morning_break_start_date',
    'morning_break_end_date',
    'afternoon_break_start_date',
    'afternoon_break_end_date',
] as const;

/**
 * Reset on every open, prefilled with the shift as it reads today: a
 * correction is almost always one punch, and retyping the others is how a
 * second mistake gets made.
 */
watch(
    () => [props.open, props.shift] as const,
    ([open, shift]) => {
        if (!open) {
            return;
        }

        form.clearErrors();
        form.time_entry_id = shift?.id ?? null;
        form.work_date = shift?.work_date ?? props.defaultDate;
        form.clock_in = shift?.clock_in_time ?? '';
        form.meal_break_start = shift?.meal_break_start_time ?? '';
        form.meal_break_end = shift?.meal_break_end_time ?? '';
        form.clock_out = shift?.clock_out_time ?? '';
        datePunchesTo(form.work_date);

        for (const key of restBreakKeys) {
            form[key] = shift?.[`${key}_time`] ?? '';
        }

        if (shift) {
            // Each punch keeps the day it was recorded on; one not yet made
            // takes the day of the punch before it.
            form.clock_in_date = shift.clock_in_date ?? shift.work_date;
            form.meal_break_start_date =
                shift.meal_break_start_date ?? form.clock_in_date;
            form.meal_break_end_date =
                shift.meal_break_end_date ?? form.meal_break_start_date;
            form.clock_out_date =
                shift.clock_out_date ?? form.meal_break_end_date;

            for (const key of restBreakKeys) {
                form[`${key}_date`] =
                    shift[`${key}_date`] ?? form.clock_in_date;
            }
        }

        form.reason = '';
        datedFrom = form.work_date;
    },
    { immediate: true },
);

// The punches follow the date worked, keeping their place in the shift: a
// night shift moved back a day still ends the morning after its new date.
// Driven by the input rather than a watcher, so that filling the form in on
// open is not mistaken for someone moving the date.

const followWorkDate = () => {
    const date = form.work_date;

    if (date && datedFrom) {
        const days = Math.round(
            (new Date(`${date}T00:00:00`).getTime() -
                new Date(`${datedFrom}T00:00:00`).getTime()) /
                86_400_000,
        );

        for (const key of punchDateKeys) {
            form[key] = addDays(form[key] || datedFrom, days);
        }
    }

    datedFrom = date;
};

const submit = () => {
    form.post(attendanceRequests.store.url(), {
        preserveScroll: true,
        onSuccess: () => emit('update:open', false),
    });
};

const fields = [
    { key: 'clock_in', label: 'Time In' },
    { key: 'morning_break_start', label: 'Morning Break Start (optional)' },
    { key: 'morning_break_end', label: 'Morning Break End' },
    { key: 'meal_break_start', label: 'Meal Break Start' },
    { key: 'meal_break_end', label: 'Meal Break End' },
    { key: 'afternoon_break_start', label: 'Afternoon Break Start (optional)' },
    { key: 'afternoon_break_end', label: 'Afternoon Break End' },
    { key: 'clock_out', label: 'Time Out' },
] as const;
</script>

<template>
    <Dialog :open="open" @update:open="(value) => emit('update:open', value)">
        <DialogContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>Request an Attendance Correction</DialogTitle>
                <DialogDescription>
                    You cannot edit your own attendance. Set the times as they
                    should read, say what happened, and an admin will decide.
                </DialogDescription>
            </DialogHeader>

            <form class="grid gap-4" @submit.prevent="submit">
                <div>
                    <Label for="correction_work_date">Date worked</Label>
                    <input
                        id="correction_work_date"
                        v-model="form.work_date"
                        type="date"
                        @change="followWorkDate"
                        class="mt-2 flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-60"
                    />
                    <InputError class="mt-1" :message="form.errors.work_date" />
                    <InputError
                        class="mt-1"
                        :message="form.errors.time_entry_id"
                    />
                    <p
                        v-if="movesShift"
                        class="mt-1 text-xs text-amber-700 dark:text-amber-400"
                    >
                        This asks for the shift recorded on
                        {{ shift?.work_date }} to be moved to this date.
                    </p>
                    <p
                        v-else-if="shift === null"
                        class="mt-1 text-xs text-muted-foreground"
                    >
                        No shift was recorded for this day, so approving this
                        will create one.
                    </p>
                </div>

                <!-- Date and time side by side: a night shift's later punches
                     fall on the morning after, and the date says which. -->
                <div class="grid gap-3">
                    <div v-for="field in fields" :key="field.key">
                        <Label :for="`correction_${field.key}`" class="text-xs">
                            {{ field.label }}
                        </Label>
                        <div class="mt-1.5 grid grid-cols-2 gap-2">
                            <input
                                :id="`correction_${field.key}_date`"
                                v-model="form[`${field.key}_date`]"
                                type="date"
                                :min="form.work_date"
                                :max="
                                    field.key === 'clock_in'
                                        ? form.work_date
                                        : nextDay
                                "
                                :aria-label="`${field.label} date`"
                                class="flex h-9 w-full rounded-md border border-input bg-transparent px-2 py-1 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                            />
                            <input
                                :id="`correction_${field.key}`"
                                v-model="form[field.key]"
                                type="time"
                                :aria-label="`${field.label} time`"
                                class="flex h-9 w-full rounded-md border border-input bg-transparent px-2 py-1 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                            />
                        </div>
                        <InputError
                            class="mt-1"
                            :message="
                                form.errors[`${field.key}_date`] ??
                                (field.key === 'clock_in'
                                    ? undefined
                                    : form.errors[field.key])
                            "
                        />
                    </div>
                </div>
                <InputError :message="form.errors.clock_in" />

                <div>
                    <Label for="correction_reason">Reason</Label>
                    <Textarea
                        id="correction_reason"
                        v-model="form.reason"
                        class="mt-2"
                        rows="3"
                        placeholder="e.g. I forgot to punch out; I left the office at 6:00 PM."
                    />
                    <InputError class="mt-1" :message="form.errors.reason" />
                </div>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="ghost"
                        @click="emit('update:open', false)"
                    >
                        Cancel
                    </Button>
                    <Button type="submit" :disabled="form.processing">
                        Send Request
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
