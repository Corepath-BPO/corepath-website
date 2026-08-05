<script setup lang="ts">
import { Card, CardContent } from '@/components/ui/card';
import ConsultationRows from './ConsultationRows.vue';
import type { Change, Consultation, OwnerOption, StatusOption } from './types';

defineProps<{
    consultations: Consultation[];
    statuses: StatusOption[];
    owners: OwnerOption[];
}>();

const emit = defineEmits<{
    change: [consultation: Consultation, payload: Change];
    remove: [consultation: Consultation];
}>();
</script>

<template>
    <Card>
        <CardContent class="overflow-x-auto p-0">
            <ConsultationRows
                :consultations="consultations"
                :statuses="statuses"
                :owners="owners"
                @change="(c, payload) => emit('change', c, payload)"
                @remove="(c) => emit('remove', c)"
            />
        </CardContent>
    </Card>
</template>
