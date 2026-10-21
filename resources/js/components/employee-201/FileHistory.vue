<script setup lang="ts">
import {
    ArrowRight,
    ChevronDown,
    FilePlus2,
    FileX2,
    History,
    PencilLine,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';

type LogEntry = {
    id: number;
    section: string;
    action: string;
    subject: string | null;
    changes: Record<
        string,
        { from: string | null; to: string | null } | string | null
    > | null;
    by: string | null;
    at: string | null;
};

const props = defineProps<{ history: LogEntry[] }>();

const expanded = ref(false);
const PREVIEW = 4;

// The model class name is what gets stored, since it survives table renames.
// Turning it into something readable belongs here, not in the database.
const sectionLabels: Record<string, string> = {
    EmployeePds: 'Personal Information',
    EmployeeEducation: 'Education',
    EmployeeWorkExperience: 'Work Experience',
    EmployeeTraining: 'Training',
    EmployeeTrainingCertificate: 'Training Certificate',
    EmployeeEligibility: 'Eligibility',
    EmployeeVoluntaryWork: 'Voluntary Work',
    EmployeeChild: 'Children',
    EmployeeReference: 'References',
    EmployeeSkill: 'Skills',
    EmployeeDocument: 'Documents',
};

const actionStyles: Record<
    string,
    { icon: typeof History; verb: string; dot: string; text: string }
> = {
    created: {
        icon: FilePlus2,
        verb: 'Added',
        dot: 'bg-emerald-500',
        text: 'text-emerald-600 dark:text-emerald-400',
    },
    updated: {
        icon: PencilLine,
        verb: 'Updated',
        dot: 'bg-sky-500',
        text: 'text-sky-600 dark:text-sky-400',
    },
    deleted: {
        icon: FileX2,
        verb: 'Removed',
        dot: 'bg-rose-500',
        text: 'text-rose-600 dark:text-rose-400',
    },
};

const styleFor = (action: string) =>
    actionStyles[action] ?? {
        icon: History,
        verb: action,
        dot: 'bg-muted-foreground',
        text: 'text-muted-foreground',
    };

const label = (section: string) => sectionLabels[section] ?? section;

const fieldLabel = (field: string) =>
    field.replaceAll('_', ' ').replace(/\b\w/g, (c) => c.toUpperCase());

const isChangePair = (
    value: unknown,
): value is { from: string | null; to: string | null } =>
    typeof value === 'object' &&
    value !== null &&
    'from' in value &&
    'to' in value;

const changeCount = (entry: LogEntry) =>
    Object.keys(entry.changes ?? {}).length;

const visible = computed(() =>
    expanded.value ? props.history : props.history.slice(0, PREVIEW),
);

// Long values make the row unreadable; the full text is still in the tooltip.
const truncate = (value: string | null) => {
    const text = value ?? '—';

    return text.length > 60 ? `${text.slice(0, 60)}…` : text;
};
</script>

<template>
    <section class="rounded-xl border bg-card">
        <header
            class="flex items-center justify-between gap-3 border-b px-4 py-3"
        >
            <div class="flex items-center gap-2">
                <History class="h-4 w-4 text-muted-foreground" />
                <h3 class="text-sm font-semibold">Change history</h3>
            </div>
            <span
                v-if="history.length > 0"
                class="text-xs text-muted-foreground"
            >
                {{ history.length }}
                {{ history.length === 1 ? 'entry' : 'entries' }}
            </span>
        </header>

        <div v-if="history.length === 0" class="px-4 py-10 text-center">
            <p class="text-sm text-muted-foreground">
                No changes recorded yet.
            </p>
            <p class="mt-1 text-xs text-muted-foreground">
                Edits to this Information Sheet will appear here with who made
                them.
            </p>
        </div>

        <template v-else>
            <ol class="relative ml-7 border-l py-4 pr-4 pl-6">
                <li
                    v-for="(entry, index) in visible"
                    :key="entry.id"
                    :class="index === visible.length - 1 ? '' : 'pb-4'"
                >
                    <span
                        class="absolute -left-[5px] mt-1.5 h-2.5 w-2.5 rounded-full ring-4 ring-card"
                        :class="styleFor(entry.action).dot"
                    />

                    <!-- Each entry expands on its own. The summary line is
                         always readable; the field-by-field detail is opt-in,
                         since a single edit can touch a dozen fields. -->
                    <Collapsible
                        v-if="changeCount(entry) > 0"
                        class="rounded-lg transition-colors hover:bg-muted/40"
                    >
                        <CollapsibleTrigger
                            class="group flex w-full items-start justify-between gap-3 rounded-lg px-2 py-1 text-left"
                        >
                            <span class="min-w-0">
                                <span
                                    class="flex flex-wrap items-baseline gap-x-1.5 gap-y-0.5"
                                >
                                    <component
                                        :is="styleFor(entry.action).icon"
                                        class="h-3.5 w-3.5 shrink-0 self-center"
                                        :class="styleFor(entry.action).text"
                                    />
                                    <span
                                        class="text-sm font-medium"
                                        :class="styleFor(entry.action).text"
                                    >
                                        {{ styleFor(entry.action).verb }}
                                    </span>
                                    <span class="text-sm">{{
                                        label(entry.section)
                                    }}</span>
                                    <span
                                        v-if="entry.subject"
                                        class="text-sm text-muted-foreground"
                                    >
                                        — {{ entry.subject }}
                                    </span>
                                </span>
                                <span
                                    class="mt-0.5 block text-xs text-muted-foreground"
                                >
                                    {{ entry.by ?? 'System' }} &middot;
                                    {{ entry.at }} &middot;
                                    {{ changeCount(entry) }}
                                    {{
                                        changeCount(entry) === 1
                                            ? 'field'
                                            : 'fields'
                                    }}
                                </span>
                            </span>

                            <ChevronDown
                                class="mt-1 h-4 w-4 shrink-0 text-muted-foreground transition-transform duration-200 group-data-[state=open]:rotate-180"
                            />
                        </CollapsibleTrigger>

                        <CollapsibleContent>
                            <dl
                                class="mx-2 mt-1 mb-2 grid gap-1 rounded-lg bg-muted/60 p-2.5 text-xs"
                            >
                                <div
                                    v-for="(value, field) in entry.changes"
                                    :key="field"
                                    class="flex flex-wrap items-baseline gap-x-2 gap-y-0.5"
                                >
                                    <dt
                                        class="min-w-28 font-medium text-muted-foreground"
                                    >
                                        {{ fieldLabel(String(field)) }}
                                    </dt>
                                    <dd
                                        v-if="isChangePair(value)"
                                        class="flex flex-wrap items-baseline gap-1.5"
                                    >
                                        <span
                                            class="text-muted-foreground line-through"
                                            :title="value.from ?? ''"
                                        >
                                            {{ truncate(value.from) }}
                                        </span>
                                        <ArrowRight
                                            class="h-3 w-3 shrink-0 self-center text-muted-foreground"
                                        />
                                        <span :title="value.to ?? ''">{{
                                            truncate(value.to)
                                        }}</span>
                                    </dd>
                                    <dd v-else :title="String(value ?? '')">
                                        {{ truncate(value as string | null) }}
                                    </dd>
                                </div>
                            </dl>
                        </CollapsibleContent>
                    </Collapsible>

                    <!-- Nothing to expand, so no trigger: a chevron that opens
                         an empty panel is worse than no chevron. -->
                    <div v-else class="px-2 py-1">
                        <div
                            class="flex flex-wrap items-baseline gap-x-1.5 gap-y-0.5"
                        >
                            <component
                                :is="styleFor(entry.action).icon"
                                class="h-3.5 w-3.5 shrink-0 self-center"
                                :class="styleFor(entry.action).text"
                            />
                            <span
                                class="text-sm font-medium"
                                :class="styleFor(entry.action).text"
                            >
                                {{ styleFor(entry.action).verb }}
                            </span>
                            <span class="text-sm">{{
                                label(entry.section)
                            }}</span>
                            <span
                                v-if="entry.subject"
                                class="text-sm text-muted-foreground"
                            >
                                — {{ entry.subject }}
                            </span>
                        </div>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            {{ entry.by ?? 'System' }} &middot; {{ entry.at }}
                        </p>
                    </div>
                </li>
            </ol>

            <div v-if="history.length > PREVIEW" class="border-t px-4 py-2">
                <Button
                    variant="ghost"
                    size="sm"
                    class="w-full"
                    @click="expanded = !expanded"
                >
                    {{
                        expanded
                            ? 'Show less'
                            : `Show all ${history.length} entries`
                    }}
                </Button>
            </div>
        </template>
    </section>
</template>
