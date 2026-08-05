<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Building2, CalendarClock, Mail, User } from 'lucide-vue-next';
import { Badge } from '@/components/ui/badge';
import * as adminConsultations from '@/routes/admin/consultations';
import type { Consultation } from './types';

defineProps<{
    consultation: Consultation;
    /** The board already partitions by status, so its cards omit the email
     *  line and stay short enough to scan a column of them at a glance. */
    compact?: boolean;
}>();
</script>

<template>
    <div>
        <Link
            :href="adminConsultations.show(consultation.id).url"
            class="font-medium hover:underline"
        >
            {{ consultation.name }}
        </Link>

        <p
            v-if="consultation.company"
            class="mt-1 flex items-center gap-1.5 text-xs text-muted-foreground"
        >
            <Building2 class="h-3 w-3 shrink-0" />
            <span class="truncate">{{ consultation.company }}</span>
        </p>

        <p
            v-if="!compact"
            class="mt-1 flex items-center gap-1.5 text-xs text-muted-foreground"
        >
            <Mail class="h-3 w-3 shrink-0" />
            <span class="truncate">{{ consultation.email }}</span>
        </p>

        <p
            v-if="consultation.position_wanted"
            class="mt-2 line-clamp-2 text-xs"
        >
            {{ consultation.position_wanted }}
        </p>

        <div class="mt-3 flex flex-wrap items-center gap-2">
            <span
                class="flex items-center gap-1.5 text-xs text-muted-foreground"
            >
                <User class="h-3 w-3 shrink-0" />
                {{ consultation.owner ?? 'Unassigned' }}
            </span>

            <Badge v-if="consultation.is_overdue" variant="destructive">
                Overdue
            </Badge>
            <Badge v-else-if="consultation.is_due_today" variant="secondary">
                Due today
            </Badge>
            <span
                v-else-if="consultation.follow_up_label"
                class="flex items-center gap-1.5 text-xs text-muted-foreground"
            >
                <CalendarClock class="h-3 w-3 shrink-0" />
                {{ consultation.follow_up_label }}
            </span>
        </div>
    </div>
</template>
