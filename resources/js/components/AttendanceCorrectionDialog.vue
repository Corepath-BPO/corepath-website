<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';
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
import InputError from '@/components/InputError.vue';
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
    reason: '',
});

/**
 * Reset on every open, prefilled with the shift as it reads today: a
 * correction is almost always one punch out of four, and retyping the other
 * three is how a second mistake gets made.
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
        form.reason = '';
    },
    { immediate: true },
);

const submit = () => {
    form.post(attendanceRequests.store.url(), {
        preserveScroll: true,
        onSuccess: () => emit('update:open', false),
    });
};

const fields = [
    { key: 'clock_in', label: 'Time In' },
    { key: 'meal_break_start', label: 'Break Start' },
    { key: 'meal_break_end', label: 'Break End' },
    { key: 'clock_out', label: 'Time Out' },
] as const;
</script>

<template>
    <Dialog
        :open="open"
        @update:open="(value) => emit('update:open', value)"
    >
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
                        :disabled="shift !== null"
                        class="mt-2 flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-60"
                    />
                    <InputError class="mt-1" :message="form.errors.work_date" />
                    <InputError
                        class="mt-1"
                        :message="form.errors.time_entry_id"
                    />
                    <p
                        v-if="shift === null"
                        class="mt-1 text-xs text-muted-foreground"
                    >
                        No shift was recorded for this day, so approving this
                        will create one.
                    </p>
                </div>

                <!-- Two per row on a phone: four time inputs in one column
                     push the reason box below the fold at 390px. -->
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <div v-for="field in fields" :key="field.key">
                        <Label :for="`correction_${field.key}`" class="text-xs">
                            {{ field.label }}
                        </Label>
                        <input
                            :id="`correction_${field.key}`"
                            v-model="form[field.key]"
                            type="time"
                            class="mt-1.5 flex h-9 w-full rounded-md border border-input bg-transparent px-2 py-1 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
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
