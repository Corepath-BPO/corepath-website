<script setup lang="ts">
import { computed } from 'vue';

/**
 * The Notice to Explain's sections on one record, as both the employee's
 * copy and HR's list show them. Rows left blank on the form are not shown.
 */
const props = defineProps<{
    record: {
        control_number: string | null;
        incident_location: string | null;
        evidence: string[];
        reference_details: string | null;
        probable_violations: string[];
        policy_provisions: string | null;
        probable_penalty: string | null;
        violation_types?: string[];
        reported_on?: string | null;
        hearing_on?: string | null;
    };
}>();

const rows = computed(() =>
    [
        { label: 'Control No.', value: props.record.control_number },
        { label: 'Reported', value: props.record.reported_on },
        { label: 'Location', value: props.record.incident_location },
        { label: 'Based on', value: props.record.evidence.join(', ') },
        { label: 'Reference', value: props.record.reference_details },
        {
            label: 'Probable violation',
            value: props.record.probable_violations.join(', '),
        },
        { label: 'Policy provisions', value: props.record.policy_provisions },
        {
            label: 'Violation type',
            value: props.record.violation_types?.join(', '),
        },
        { label: 'Probable penalty', value: props.record.probable_penalty },
        { label: 'Hearing', value: props.record.hearing_on },
    ].filter((row) => row.value),
);
</script>

<template>
    <dl
        v-if="rows.length"
        class="grid gap-x-4 gap-y-1 text-sm sm:grid-cols-[auto_1fr]"
    >
        <template v-for="row in rows" :key="row.label">
            <dt class="text-muted-foreground">{{ row.label }}</dt>
            <dd class="break-words whitespace-pre-line">{{ row.value }}</dd>
        </template>
    </dl>
</template>
