<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Check, CircleDashed, MinusCircle, Upload } from 'lucide-vue-next';
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';

export type ChecklistEntry = {
    document_type_id: number;
    name: string;
    status: 'uploaded' | 'received' | 'not_applicable' | 'missing';
    status_label: string;
    marked_by: string | null;
    marked_at: string | null;
    mark_url: string | null;
};

const props = defineProps<{
    checklist: ChecklistEntry[];
    /** Admins and the owner may upload a missing document. */
    canUpload: boolean;
}>();

const emit = defineEmits<{ upload: [documentTypeId: number] }>();

const outstanding = computed(() =>
    props.checklist.filter((entry) => entry.status === 'missing'),
);

function mark(
    entry: ChecklistEntry,
    kind: 'received' | 'not_applicable',
): void {
    if (entry.mark_url) {
        router.put(entry.mark_url, { kind }, { preserveScroll: true });
    }
}

function unmark(entry: ChecklistEntry): void {
    if (entry.mark_url) {
        router.delete(entry.mark_url, { preserveScroll: true });
    }
}
</script>

<template>
    <div v-if="checklist.length > 0" class="border-b p-4">
        <div class="mb-3 flex items-center justify-between gap-2">
            <h4 class="text-sm font-semibold">Required documents</h4>
            <Badge
                variant="secondary"
                :class="
                    outstanding.length > 0
                        ? 'bg-amber-500/10 text-amber-600'
                        : 'bg-emerald-500/10 text-emerald-600'
                "
            >
                {{
                    outstanding.length > 0
                        ? `${outstanding.length} still to submit`
                        : 'All in'
                }}
            </Badge>
        </div>
        <ul class="divide-y rounded-lg border">
            <li
                v-for="entry in checklist"
                :key="entry.document_type_id"
                class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 text-sm"
            >
                <span class="flex items-center gap-2">
                    <Check
                        v-if="entry.status === 'uploaded'"
                        class="size-4 text-emerald-600"
                    />
                    <Check
                        v-else-if="entry.status === 'received'"
                        class="size-4 text-emerald-600/60"
                    />
                    <MinusCircle
                        v-else-if="entry.status === 'not_applicable'"
                        class="size-4 text-muted-foreground"
                    />
                    <CircleDashed v-else class="size-4 text-amber-600" />
                    {{ entry.name }}
                    <span class="text-xs text-muted-foreground">
                        {{ entry.status_label
                        }}<template v-if="entry.marked_by">
                            · {{ entry.marked_by }}, {{ entry.marked_at }}
                        </template>
                    </span>
                </span>
                <span class="flex gap-1">
                    <Button
                        v-if="
                            canUpload &&
                            entry.status !== 'uploaded' &&
                            entry.status !== 'not_applicable'
                        "
                        size="sm"
                        variant="outline"
                        @click="emit('upload', entry.document_type_id)"
                    >
                        <Upload class="mr-1 size-3.5" /> Upload
                    </Button>
                    <template
                        v-if="entry.mark_url && entry.status === 'missing'"
                    >
                        <Button
                            size="sm"
                            variant="ghost"
                            @click="mark(entry, 'received')"
                        >
                            Mark received
                        </Button>
                        <Button
                            size="sm"
                            variant="ghost"
                            @click="mark(entry, 'not_applicable')"
                        >
                            N/A
                        </Button>
                    </template>
                    <Button
                        v-if="
                            entry.mark_url &&
                            (entry.status === 'received' ||
                                entry.status === 'not_applicable')
                        "
                        size="sm"
                        variant="ghost"
                        @click="unmark(entry)"
                    >
                        Undo
                    </Button>
                </span>
            </li>
        </ul>
    </div>
</template>
