<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { overtimeStatusClass } from '@/types/overtime';
import type { ShiftOvertime } from '@/types/overtime';

/**
 * Marks a punched shift as overtime, with where the request stands.
 *
 * Renders nothing for a shift that is not overtime: overtime is filed, never
 * inferred, so a shift with no request behind it carries no mark at all.
 */
defineProps<{
    overtime: ShiftOvertime | null;
}>();
</script>

<template>
    <Badge
        v-if="overtime !== null"
        variant="secondary"
        :class="overtimeStatusClass(overtime.status)"
        :title="`${overtime.duration} of this shift falls inside an overtime request that is ${overtime.status_label.toLowerCase()}.`"
    >
        Overtime {{ overtime.duration }} · {{ overtime.status_label }}
    </Badge>
</template>
