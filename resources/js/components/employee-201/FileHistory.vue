<script setup lang="ts">
import { History } from 'lucide-vue-next';
import { ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';

type LogEntry = {
    id: number;
    section: string;
    action: string;
    subject: string | null;
    changes: Record<string, { from: string | null; to: string | null } | string | null> | null;
    by: string | null;
    at: string | null;
};

const props = defineProps<{ history: LogEntry[] }>();

const expanded = ref(false);

// The model class name is what gets stored, since it survives table renames.
// Turning it into something readable belongs here, not in the database.
const sectionLabels: Record<string, string> = {
    EmployeePds: 'Personal Information',
    EmployeeEducation: 'Education',
    EmployeeWorkExperience: 'Work Experience',
    EmployeeTraining: 'Training',
    EmployeeEligibility: 'Eligibility',
    EmployeeVoluntaryWork: 'Voluntary Work',
    EmployeeChild: 'Children',
    EmployeeReference: 'References',
    EmployeeSkill: 'Skills',
    EmployeeDocument: 'Documents',
};

const label = (section: string) => sectionLabels[section] ?? section;

const actionVariant = (action: string) =>
    action === 'deleted' ? 'destructive' : action === 'created' ? 'default' : 'secondary';

const isChangePair = (value: unknown): value is { from: string | null; to: string | null } =>
    typeof value === 'object' && value !== null && 'from' in value && 'to' in value;

const visible = () => (expanded.value ? props.history : props.history.slice(0, 5));
</script>

<template>
    <section class="rounded-xl border bg-card p-4">
        <div class="mb-3 flex items-center gap-2">
            <History class="h-5 w-5 text-muted-foreground" />
            <h3 class="font-semibold">Change history</h3>
        </div>

        <p v-if="history.length === 0" class="text-sm text-muted-foreground">
            No changes recorded yet.
        </p>

        <ol v-else class="flex flex-col gap-3">
            <li
                v-for="entry in visible()"
                :key="entry.id"
                class="rounded-lg border p-3 text-sm"
            >
                <div class="mb-1 flex flex-wrap items-center gap-2">
                    <Badge :variant="actionVariant(entry.action)">{{ entry.action }}</Badge>
                    <span class="font-medium">{{ label(entry.section) }}</span>
                    <span v-if="entry.subject" class="text-muted-foreground">— {{ entry.subject }}</span>
                </div>

                <ul v-if="entry.changes" class="mt-1 flex flex-col gap-0.5">
                    <li
                        v-for="(value, field) in entry.changes"
                        :key="field"
                        class="text-xs text-muted-foreground"
                    >
                        <span class="font-medium">{{ String(field).replaceAll('_', ' ') }}:</span>
                        <template v-if="isChangePair(value)">
                            <span class="line-through">{{ value.from ?? '—' }}</span>
                            &rarr;
                            <span class="text-foreground">{{ value.to ?? '—' }}</span>
                        </template>
                        <template v-else>
                            {{ value ?? '—' }}
                        </template>
                    </li>
                </ul>

                <p class="mt-1 text-xs text-muted-foreground">
                    {{ entry.by ?? 'System' }} &middot; {{ entry.at }}
                </p>
            </li>
        </ol>

        <Button
            v-if="history.length > 5"
            variant="ghost"
            size="sm"
            class="mt-3"
            @click="expanded = !expanded"
        >
            {{ expanded ? 'Show less' : `Show all ${history.length} entries` }}
        </Button>
    </section>
</template>
