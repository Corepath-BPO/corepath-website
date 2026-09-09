<script setup lang="ts">
import { AlertTriangle, Check } from 'lucide-vue-next';
import type { OvertimeAttendance } from '@/types/overtime';

/**
 * What the clock recorded on the day being claimed for, shown beside the
 * claim itself. An approver should not have to open the attendance screen in
 * another tab to find out whether the hours were actually worked.
 */
defineProps<{ attendance: OvertimeAttendance }>();
</script>

<template>
    <div class="text-xs">
        <p v-if="!attendance.has_punches" class="text-muted-foreground">
            No punches recorded that day.
        </p>
        <template v-else>
            <p
                v-for="(shift, index) in attendance.shifts"
                :key="index"
                class="text-muted-foreground tabular-nums"
            >
                {{ shift.in }} – {{ shift.out }}
                <span class="text-foreground">({{ shift.worked }})</span>
            </p>
            <p
                class="mt-1 flex items-center gap-1 font-medium"
                :class="
                    attendance.covers_request
                        ? 'text-emerald-600'
                        : 'text-amber-600'
                "
            >
                <Check v-if="attendance.covers_request" class="size-3.5" />
                <AlertTriangle v-else class="size-3.5" />
                {{ attendance.covered }} punched in this window
            </p>
        </template>
    </div>
</template>
