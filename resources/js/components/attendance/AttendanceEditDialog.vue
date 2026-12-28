<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';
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
import { Input } from '@/components/ui/input';
import * as adminAttendance from '@/routes/admin/attendance';
import type { RestBreakValues } from '@/types/attendance';

/** A shift as the editor needs it: TimeEntry::editorValues() plus its id. */
export type EditableTimeEntry = RestBreakValues & {
    id: number;
    work_date: string;
    clock_in_date: string | null;
    clock_in_time: string | null;
    meal_break_start_date: string | null;
    meal_break_start_time: string | null;
    meal_break_end_date: string | null;
    meal_break_end_time: string | null;
    clock_out_date: string | null;
    clock_out_time: string | null;
};

const props = defineProps<{
    /** Null keeps the dialog closed. */
    entry: EditableTimeEntry | null;
    employeeName: string;
}>();

const emit = defineEmits<{ close: [] }>();

const form = useForm({
    clock_in_date: '',
    clock_in: '',
    meal_break_start_date: '',
    meal_break_start: '',
    meal_break_end_date: '',
    meal_break_end: '',
    clock_out_date: '',
    clock_out: '',
    morning_break_start_date: '',
    morning_break_start: '',
    morning_break_end_date: '',
    morning_break_end: '',
    afternoon_break_start_date: '',
    afternoon_break_start: '',
    afternoon_break_end_date: '',
    afternoon_break_end: '',
});

const restBreakKeys = [
    'morning_break_start',
    'morning_break_end',
    'afternoon_break_start',
    'afternoon_break_end',
] as const;

/**
 * Clock in, meal break and clock out must stay in this order. The two paid
 * rest breaks may fall anywhere in the shift, clear of the other breaks.
 */
const punchFields = [
    { key: 'clock_in', label: 'Clock In' },
    { key: 'morning_break_start', label: 'Morning Break Start' },
    { key: 'morning_break_end', label: 'Morning Break End' },
    { key: 'meal_break_start', label: 'Meal Break Start' },
    { key: 'meal_break_end', label: 'Meal Break End' },
    { key: 'afternoon_break_start', label: 'Afternoon Break Start' },
    { key: 'afternoon_break_end', label: 'Afternoon Break End' },
    { key: 'clock_out', label: 'Clock Out' },
] as const;

watch(
    () => props.entry,
    (entry) => {
        if (!entry) {
            return;
        }

        form.clearErrors();
        // A punch not yet made defaults to the date of the one before it, so
        // typing only a time still lands it on the right day.
        form.clock_in_date = entry.clock_in_date ?? entry.work_date;
        form.clock_in = entry.clock_in_time ?? '';
        form.meal_break_start_date =
            entry.meal_break_start_date ?? form.clock_in_date;
        form.meal_break_start = entry.meal_break_start_time ?? '';
        form.meal_break_end_date =
            entry.meal_break_end_date ?? form.meal_break_start_date;
        form.meal_break_end = entry.meal_break_end_time ?? '';
        form.clock_out_date = entry.clock_out_date ?? form.meal_break_end_date;
        form.clock_out = entry.clock_out_time ?? '';

        for (const key of restBreakKeys) {
            form[`${key}_date`] = entry[`${key}_date`] ?? form.clock_in_date;
            form[key] = entry[`${key}_time`] ?? '';
        }
    },
    { immediate: true },
);

const close = () => {
    form.reset();
    emit('close');
};

const submit = () => {
    if (!props.entry) {
        return;
    }

    form.put(adminAttendance.update(props.entry.id).url, {
        preserveScroll: true,
        onSuccess: () => close(),
    });
};
</script>

<template>
    <Dialog :open="entry !== null" @update:open="(v) => (v ? null : close())">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Edit Attendance</DialogTitle>
                <DialogDescription v-if="entry">
                    {{ employeeName }} · {{ entry.work_date }}. Leave a time
                    blank to clear that punch. Moving the clock-in date moves
                    the shift to that day.
                </DialogDescription>
            </DialogHeader>

            <div class="space-y-4">
                <div v-for="punch in punchFields" :key="punch.key">
                    <label
                        class="text-sm font-medium"
                        :for="`${punch.key}_date`"
                    >
                        {{ punch.label }}
                    </label>
                    <div class="mt-2 grid grid-cols-2 gap-2">
                        <Input
                            :id="`${punch.key}_date`"
                            v-model="form[`${punch.key}_date`]"
                            type="date"
                            :aria-label="`${punch.label} date`"
                        />
                        <Input
                            :id="punch.key"
                            v-model="form[punch.key]"
                            type="time"
                            :aria-label="`${punch.label} time`"
                        />
                    </div>
                    <InputError
                        class="mt-1"
                        :message="
                            form.errors[punch.key] ??
                            form.errors[`${punch.key}_date`]
                        "
                    />
                </div>
            </div>

            <DialogFooter>
                <Button type="button" variant="outline" @click="close">
                    Cancel
                </Button>
                <Button
                    type="button"
                    :disabled="form.processing"
                    @click="submit"
                >
                    {{ form.processing ? 'Saving...' : 'Save' }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
