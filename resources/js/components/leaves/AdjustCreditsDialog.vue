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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { formatCredits } from '@/lib/leave-credits';
import { store as storeLeaveCredits } from '@/routes/admin/leave-credits';

const props = defineProps<{
    /** Null closes the dialog; setting it opens on that employee. */
    employee: { id: number; name: string | null; leave_balance: number } | null;
    types: { value: string; label: string }[];
}>();

const emit = defineEmits<{ close: [] }>();

const form = useForm({ type: 'grant', days: '', note: '' });

const open = computed({
    get: () => props.employee !== null,
    set: (value: boolean) => {
        if (!value) {
            emit('close');
        }
    },
});

// A fresh dialog every time: a stale figure left in the field is a wrong
// adjustment waiting to be submitted against the next person opened.
watch(
    () => props.employee?.id,
    (id) => {
        if (id !== undefined) {
            form.reset();
            form.clearErrors();
        }
    },
);

const isCorrection = computed(() => form.type === 'correction');

/**
 * What the balance becomes if this is submitted, so the effect is visible
 * before it is applied rather than only in the toast afterwards.
 */
const projected = computed<number | null>(() => {
    const current = props.employee?.leave_balance ?? 0;
    const entered = Number.parseFloat(form.days);

    if (Number.isNaN(entered)) {
        return null;
    }

    if (isCorrection.value) {
        return entered;
    }

    // A deduction is allowed to take the balance below zero: leave advanced
    // against credits not yet earned is owed back, and clamping the preview at
    // zero would promise an outcome the ledger will not produce. A grant only
    // ever adds.
    return form.type === 'deduction' ? current - entered : current + entered;
});

/** Whether this adjustment leaves the employee owing leave. */
const goesNegative = computed<boolean>(
    () => projected.value !== null && projected.value < 0,
);

const daysLabel = computed(() =>
    isCorrection.value ? 'Set balance to (days)' : 'Days',
);

const submit = (): void => {
    if (props.employee === null) {
        return;
    }

    form.post(storeLeaveCredits(props.employee.id).url, {
        preserveScroll: true,
        onSuccess: () => emit('close'),
    });
};
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Adjust Leave Credits</DialogTitle>
                <DialogDescription>
                    {{ employee?.name }} currently has
                    <span
                        class="font-semibold"
                        :class="
                            (employee?.leave_balance ?? 0) < 0
                                ? 'text-destructive'
                                : 'text-foreground'
                        "
                    >
                        {{ formatCredits(employee?.leave_balance ?? 0) }}
                        days </span
                    >. Every adjustment is recorded in their credit history.
                </DialogDescription>
            </DialogHeader>

            <form class="grid gap-4" @submit.prevent="submit">
                <div class="grid gap-1.5">
                    <Label for="credit_type">Movement</Label>
                    <Select v-model="form.type">
                        <SelectTrigger id="credit_type" class="w-full">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="option in types"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.type" />
                </div>

                <div class="grid gap-1.5">
                    <Label for="credit_days">{{ daysLabel }}</Label>
                    <Input
                        id="credit_days"
                        v-model="form.days"
                        type="number"
                        step="0.01"
                        :min="isCorrection ? -999 : 0"
                        max="999"
                        placeholder="0.00"
                    />
                    <p class="text-xs text-muted-foreground">
                        <template v-if="projected !== null">
                            New balance:
                            <span
                                class="font-semibold"
                                :class="
                                    goesNegative
                                        ? 'text-destructive'
                                        : 'text-foreground'
                                "
                            >
                                {{ formatCredits(projected) }} days
                            </span>
                            <span v-if="goesNegative" class="text-destructive">
                                — owed back, and paid off by the monthly
                                accrual.
                            </span>
                        </template>
                        <template v-else>
                            Credits are tracked to two decimal places (the
                            monthly accrual is 0.83 days).
                        </template>
                    </p>
                    <InputError :message="form.errors.days" />
                </div>

                <div class="grid gap-1.5">
                    <Label for="credit_note">Reason</Label>
                    <Input
                        id="credit_note"
                        v-model="form.note"
                        placeholder="e.g. Perfect attendance incentive"
                    />
                    <InputError :message="form.errors.note" />
                </div>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="ghost"
                        @click="emit('close')"
                    >
                        Cancel
                    </Button>
                    <Button type="submit" :disabled="form.processing">
                        {{ form.processing ? 'Saving…' : 'Record adjustment' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
