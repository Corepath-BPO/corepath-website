<script setup lang="ts">
import { ref, watch } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Input } from '@/components/ui/input';
import type { Consultation } from './types';

const props = defineProps<{
    consultation: Consultation;
    inputClass?: string;
}>();

const emit = defineEmits<{ change: [date: string | null] }>();

const date = ref(props.consultation.follow_up_at ?? '');

watch(
    () => props.consultation.follow_up_at,
    (value) => (date.value = value ?? ''),
);

const change = (): void =>
    emit('change', date.value === '' ? null : date.value);
</script>

<template>
    <div>
        <Input
            v-model="date"
            type="date"
            :class="inputClass"
            :aria-label="`Next follow-up for ${consultation.name}`"
            @change="change"
        />
        <!-- Today reads as due rather than late -- there is still time. -->
        <Badge
            v-if="consultation.is_overdue"
            variant="destructive"
            class="mt-1"
        >
            Overdue
        </Badge>
        <Badge
            v-else-if="consultation.is_due_today"
            variant="secondary"
            class="mt-1"
        >
            Due today
        </Badge>
    </div>
</template>
