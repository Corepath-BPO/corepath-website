<script setup lang="ts">
import { GripVertical, MoreHorizontal, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import LeadCard from './LeadCard.vue';
import { statusClasses, statusRailClasses } from './types';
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

const columns = computed(() =>
    props.statuses.map((status) => ({
        ...status,
        leads: props.consultations.filter((c) => c.status === status.value),
    })),
);

/** The card being dragged, so a column can dim itself only for a real drop. */
const dragging = ref<Consultation | null>(null);
const over = ref<string | null>(null);

const startDrag = (event: DragEvent, consultation: Consultation): void => {
    dragging.value = consultation;

    if (event.dataTransfer) {
        event.dataTransfer.effectAllowed = 'move';
        // Firefox ignores a drag that carries no payload at all.
        event.dataTransfer.setData('text/plain', String(consultation.id));
    }
};

const endDrag = (): void => {
    dragging.value = null;
    over.value = null;
};

const dragOver = (status: string): void => {
    // A card dropped back where it started is not a move, so its own column
    // never lights up as a target.
    if (dragging.value !== null && dragging.value.status !== status) {
        over.value = status;
    }
};

const drop = (status: string): void => {
    const consultation = dragging.value;

    endDrag();

    if (consultation === null || consultation.status === status) {
        return;
    }

    emit('change', consultation, { status });
};

const moveTo = (consultation: Consultation, status: string): void => {
    if (consultation.status !== status) {
        emit('change', consultation, { status });
    }
};

const assign = (consultation: Consultation, ownerId: number | null): void => {
    if (consultation.assigned_to !== ownerId) {
        emit('change', consultation, { assigned_to: ownerId });
    }
};
</script>

<template>
    <!-- Six stages will not fit a laptop, so the board scrolls sideways rather
         than squeezing every column past readable. -->
    <div class="-mx-4 overflow-x-auto px-4 pb-2">
        <div class="flex min-w-max gap-4">
            <section
                v-for="column in columns"
                :key="column.value"
                class="flex w-72 shrink-0 flex-col rounded-xl border bg-card transition-colors"
                :class="
                    over === column.value
                        ? 'border-primary bg-primary/5'
                        : 'border-sidebar-border/70 dark:border-sidebar-border'
                "
                @dragover.prevent="dragOver(column.value)"
                @dragleave="over = null"
                @drop.prevent="drop(column.value)"
            >
                <header class="flex items-center gap-2 px-4 py-3">
                    <span
                        :class="[
                            'h-2 w-2 rounded-full',
                            statusRailClasses(column.value),
                        ]"
                    />
                    <h2 class="text-sm font-semibold">{{ column.label }}</h2>
                    <span
                        :class="[
                            'ml-auto rounded-full px-2 py-0.5 text-xs font-semibold',
                            statusClasses(column.value),
                        ]"
                    >
                        {{ column.leads.length }}
                    </span>
                </header>

                <div class="flex flex-1 flex-col gap-2 px-3 pb-3">
                    <p
                        v-if="column.leads.length === 0"
                        class="rounded-lg border border-dashed border-sidebar-border/70 px-3 py-6 text-center text-xs text-muted-foreground"
                    >
                        {{
                            over === column.value
                                ? 'Drop to move here'
                                : 'Nothing at this stage'
                        }}
                    </p>

                    <article
                        v-for="c in column.leads"
                        :key="c.id"
                        draggable="true"
                        class="group rounded-lg border border-sidebar-border/70 bg-background p-3 transition"
                        :class="
                            dragging?.id === c.id
                                ? 'opacity-40'
                                : 'hover:shadow-sm'
                        "
                        @dragstart="startDrag($event, c)"
                        @dragend="endDrag"
                    >
                        <div class="flex items-start gap-1">
                            <GripVertical
                                class="mt-0.5 h-4 w-4 shrink-0 cursor-grab text-muted-foreground/40 group-hover:text-muted-foreground"
                            />
                            <div class="min-w-0 flex-1">
                                <LeadCard :consultation="c" compact />
                            </div>

                            <!-- Dragging is not reachable from a keyboard, so
                                 every move a drag can make is also here. -->
                            <DropdownMenu>
                                <DropdownMenuTrigger as-child>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        class="h-7 w-7 shrink-0"
                                        :aria-label="`Actions for ${c.name}`"
                                    >
                                        <MoreHorizontal class="h-4 w-4" />
                                    </Button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent align="end">
                                    <DropdownMenuLabel>
                                        Move to
                                    </DropdownMenuLabel>
                                    <DropdownMenuItem
                                        v-for="s in statuses"
                                        :key="s.value"
                                        :disabled="s.value === c.status"
                                        @select="moveTo(c, s.value)"
                                    >
                                        {{ s.label }}
                                    </DropdownMenuItem>

                                    <DropdownMenuSeparator />
                                    <DropdownMenuLabel>
                                        Assign to
                                    </DropdownMenuLabel>
                                    <DropdownMenuItem
                                        :disabled="c.assigned_to === null"
                                        @select="assign(c, null)"
                                    >
                                        Unassigned
                                    </DropdownMenuItem>
                                    <DropdownMenuItem
                                        v-for="o in owners"
                                        :key="o.id"
                                        :disabled="c.assigned_to === o.id"
                                        @select="assign(c, o.id)"
                                    >
                                        {{ o.name }}
                                    </DropdownMenuItem>

                                    <DropdownMenuSeparator />
                                    <DropdownMenuItem
                                        variant="destructive"
                                        @select="emit('remove', c)"
                                    >
                                        <Trash2 class="h-4 w-4" />
                                        Delete
                                    </DropdownMenuItem>
                                </DropdownMenuContent>
                            </DropdownMenu>
                        </div>
                    </article>
                </div>
            </section>
        </div>
    </div>
</template>
