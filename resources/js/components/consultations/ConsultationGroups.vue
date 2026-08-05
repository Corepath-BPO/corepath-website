<script setup lang="ts">
import { ChevronDown } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import ConsultationRows from './ConsultationRows.vue';
import { statusClasses } from './types';
import type { Change, Consultation, OwnerOption, StatusOption } from './types';

const props = defineProps<{
    consultations: Consultation[];
    statuses: StatusOption[];
    owners: OwnerOption[];
}>();

const emit = defineEmits<{
    change: [consultation: Consultation, payload: Change];
    remove: [consultation: Consultation];
}>();

/**
 * Every stage gets a section, including the empty ones -- a pipeline with
 * nothing in Qualified is a fact worth seeing, not a row to hide.
 */
const groups = computed(() =>
    props.statuses.map((status) => ({
        ...status,
        leads: props.consultations.filter((c) => c.status === status.value),
    })),
);

/**
 * Won and Lost start collapsed. They are the two stages that only grow, and
 * left open they push the leads still worth working off the screen.
 */
const collapsed = ref<Record<string, boolean>>({ won: true, lost: true });

const isOpen = (status: string): boolean => collapsed.value[status] !== true;

const setOpen = (status: string, open: boolean): void => {
    collapsed.value[status] = !open;
};
</script>

<template>
    <div class="space-y-4">
        <Collapsible
            v-for="group in groups"
            :key="group.value"
            :open="isOpen(group.value)"
            class="rounded-xl border border-sidebar-border/70 bg-card dark:border-sidebar-border"
            @update:open="(open) => setOpen(group.value, open)"
        >
            <CollapsibleTrigger
                class="flex w-full items-center gap-3 px-5 py-3 text-left"
            >
                <ChevronDown
                    class="h-4 w-4 shrink-0 text-muted-foreground transition-transform"
                    :class="isOpen(group.value) ? '' : '-rotate-90'"
                />
                <span
                    :class="[
                        'rounded-full px-2.5 py-1 text-xs font-semibold',
                        statusClasses(group.value),
                    ]"
                >
                    {{ group.label }}
                </span>
                <span class="text-xs text-muted-foreground">
                    {{ group.leads.length }}
                    {{ group.leads.length === 1 ? 'lead' : 'leads' }}
                </span>
            </CollapsibleTrigger>

            <CollapsibleContent>
                <p
                    v-if="group.leads.length === 0"
                    class="px-5 pb-4 text-xs text-muted-foreground"
                >
                    Nothing at this stage.
                </p>
                <!-- The same rows the flat table renders, so switching layout
                     regroups the queue without relearning how to read it. -->
                <div v-else class="overflow-x-auto border-t">
                    <ConsultationRows
                        :consultations="group.leads"
                        :statuses="statuses"
                        :owners="owners"
                        @change="(c, payload) => emit('change', c, payload)"
                        @remove="(c) => emit('remove', c)"
                    />
                </div>
            </CollapsibleContent>
        </Collapsible>
    </div>
</template>
