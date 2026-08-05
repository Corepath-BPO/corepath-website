<script setup lang="ts">
import { ref, watch } from 'vue';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { statusClasses } from './types';
import type { StatusOption } from './types';

const props = defineProps<{
    status: string;
    statuses: StatusOption[];
    /** Tinted like a badge in dense layouts, plain where it stands alone. */
    tinted?: boolean;
    triggerClass?: string;
}>();

const emit = defineEmits<{ change: [status: string] }>();

/**
 * Mirrors the persisted status, so a request still in flight leaves the control
 * showing what the record actually says rather than what someone hoped it would
 * say.
 */
const selected = ref(props.status);

watch(
    () => props.status,
    (status) => (selected.value = status),
);

const label = (status: string): string =>
    props.statuses.find((s) => s.value === status)?.label ?? status;

const change = (value: unknown): void => {
    if (typeof value !== 'string' || value === props.status) {
        return;
    }

    selected.value = value;
    emit('change', value);
};
</script>

<template>
    <Select :model-value="selected" @update:model-value="change">
        <!-- The trigger renders its own label. Left to itself it mirrors the
             selected item's whole text, which would drag any badge along with
             it. -->
        <SelectTrigger
            :class="[
                triggerClass,
                tinted ? `border-transparent ${statusClasses(status)}` : '',
            ]"
        >
            <SelectValue>{{ label(status) }}</SelectValue>
        </SelectTrigger>
        <SelectContent>
            <SelectItem v-for="s in statuses" :key="s.value" :value="s.value">
                {{ s.label }}
            </SelectItem>
        </SelectContent>
    </Select>
</template>
