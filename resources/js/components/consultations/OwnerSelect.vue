<script setup lang="ts">
import { ref, watch } from 'vue';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { OwnerOption } from './types';

const props = defineProps<{
    assignedTo: number | null;
    owner: string | null;
    owners: OwnerOption[];
    triggerClass?: string;
}>();

const emit = defineEmits<{ change: [ownerId: number | null] }>();

/** "unassigned" is the pile that matters most and the one thing a list of user
 *  ids cannot express, so it gets a value of its own. */
const toValue = (id: number | null): string =>
    id === null ? 'unassigned' : String(id);

const selected = ref(toValue(props.assignedTo));

watch(
    () => props.assignedTo,
    (id) => (selected.value = toValue(id)),
);

const change = (value: unknown): void => {
    if (typeof value !== 'string') {
        return;
    }

    const ownerId = value === 'unassigned' ? null : Number(value);

    if (ownerId === props.assignedTo) {
        return;
    }

    selected.value = value;
    emit('change', ownerId);
};
</script>

<template>
    <Select :model-value="selected" @update:model-value="change">
        <SelectTrigger :class="triggerClass">
            <SelectValue>{{ owner ?? 'Unassigned' }}</SelectValue>
        </SelectTrigger>
        <SelectContent>
            <SelectItem value="unassigned">Unassigned</SelectItem>
            <SelectItem v-for="o in owners" :key="o.id" :value="String(o.id)">
                {{ o.name }}
            </SelectItem>
        </SelectContent>
    </Select>
</template>
