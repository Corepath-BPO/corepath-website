<script setup lang="ts">
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

export type RatingOption = { value: number; label: string };

const props = defineProps<{
    modelValue: number | null;
    options: RatingOption[];
    id?: string;
    disabled?: boolean;
}>();

const emit = defineEmits<{ 'update:modelValue': [number | null] }>();

/**
 * The select speaks strings; the rating is a number.
 *
 * Kept as an explicit bridge rather than binding the number directly, because
 * an empty select emits '' and `Number('')` is 0 — a rating the 1-5 scale does
 * not have, which the server would then reject as out of range.
 */
const selected = {
    get: () => (props.modelValue === null ? '' : String(props.modelValue)),
    set: (value: string) =>
        emit('update:modelValue', value === '' ? null : Number(value)),
};
</script>

<template>
    <Select
        :model-value="selected.get()"
        :disabled="disabled"
        @update:model-value="selected.set($event as string)"
    >
        <SelectTrigger :id="id" class="w-full">
            <SelectValue placeholder="Not rated" />
        </SelectTrigger>
        <SelectContent>
            <SelectItem
                v-for="option in options"
                :key="option.value"
                :value="String(option.value)"
            >
                {{ option.label }}
            </SelectItem>
        </SelectContent>
    </Select>
</template>
