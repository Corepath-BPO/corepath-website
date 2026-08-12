<script setup lang="ts">
import { computed } from 'vue';
import { Input } from '@/components/ui/input';

/**
 * A date field for a birthdate.
 *
 * Deliberately a plain native date input. This was three controls -- a month
 * list with a typed day and year -- which fought the on-screen number keyboard
 * on phones and dropped half-finished dates on the way through. The browser's
 * own control is easier to type into, gives phones a real date picker, and has
 * no state of its own to get out of step with the form.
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

/**
 * Y-m-d is all the input accepts, so a full ISO string from an older record is
 * trimmed to its date rather than rejected and rendered blank.
 */
const value = computed(() => (props.modelValue ?? '').slice(0, 10));

/** Nobody was born tomorrow. */
const today = new Date().toLocaleDateString('en-CA');
</script>

<template>
    <Input
        :id="id"
        type="date"
        :model-value="value"
        :disabled="disabled"
        :max="today"
        class="w-full max-w-56"
        @update:model-value="emit('update:modelValue', String($event ?? ''))"
    />
</template>
