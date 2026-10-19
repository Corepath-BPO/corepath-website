<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import SectionEditToggle from '@/components/employee-201/SectionEditToggle.vue';
import KpiList from '@/components/kpis/KpiList.vue';
import type { KpiRow } from '@/components/kpis/KpiList.vue';
import RichTextEditor from '@/components/RichTextEditor.vue';

type Section = { title: string; body: string };

/** Fixed job-description sections, in order. */
const SECTION_TITLES = [
    'Overview',
    'Position Information',
    'Duties & Responsibilities',
    'Key Performance Indicators',
    'Minimum Qualifications',
    'Standard Operating Procedures',
] as const;

/**
 * The one section that is not rich text.
 *
 * KPIs are records now, defined against the position and pointed at by the
 * monthly scores. The section keeps its place in the document -- a job
 * description that skips what someone is measured on is not a job description
 * -- but it renders those records rather than a paragraph anyone can retype.
 * Whatever HTML is still stored under this title rides along untouched in the
 * form payload; it simply stops being shown.
 */
const KPI_SECTION_TITLE = 'Key Performance Indicators';

const props = withDefaults(
    defineProps<{
        modelValue: Section[];
        canEdit: boolean;
        /** PUT endpoint that persists the section list. */
        endpoint: string;
        /**
         * Extra sections the page renders itself, listed in the navigator
         * ahead of the job-description sections. Each needs a slot of the
         * same name.
         */
        leadingSections?: { id: string; title: string }[];
        /** The position's KPIs, rendered in place of that section's body. */
        kpis?: KpiRow[];
        /** Where to define them. Empty for a reader who may not. */
        kpisManageUrl?: string;
    }>(),
    { leadingSections: () => [], kpis: () => [], kpisManageUrl: '' },
);

/** Merge stored bodies onto the fixed section list (case-insensitive match). */
function buildSections(stored: Section[]): Section[] {
    return SECTION_TITLES.map((title) => {
        const match = stored.find(
            (s) => s.title.trim().toLowerCase() === title.toLowerCase(),
        );

        return { title, body: match?.body ?? '' };
    });
}

const form = useForm<{ job_description: Section[] }>({
    job_description: buildSections(props.modelValue),
});

const editingIndex = ref<number | null>(null);

/**
 * Keyed by DOM id rather than index: the navigator now mixes sections owned
 * by this component with sections the page renders, and an index cannot
 * address both.
 */
const activeId = ref('');

const sectionDomId = (i: number) => `jd-section-${i}`;
const isKpiSection = (section: Section) => section.title === KPI_SECTION_TITLE;
const isEditing = (i: number) => editingIndex.value === i;

function startEditing(i: number): void {
    form.clearErrors();
    editingIndex.value = i;
}

function save(): void {
    form.put(props.endpoint, {
        preserveScroll: true,
        onSuccess: () => {
            editingIndex.value = null;
        },
    });
}

function cancel(): void {
    form.job_description = buildSections(props.modelValue);
    form.clearErrors();
    editingIndex.value = null;
}

function scrollTo(id: string): void {
    activeId.value = id;
    document
        .getElementById(id)
        ?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

// Re-sync with the server copy after a save/reload (when idle).
watch(
    () => props.modelValue,
    (value) => {
        if (editingIndex.value === null) {
            const next = buildSections(value);
            form.job_description = next;
            form.defaults({ job_description: next });
        }
    },
);

// --- Scroll spy ---
let observer: IntersectionObserver | null = null;

onMounted(() => {
    observer = new IntersectionObserver(
        (entries) => {
            for (const entry of entries) {
                if (entry.isIntersecting) {
                    activeId.value = entry.target.id;
                }
            }
        },
        { rootMargin: '-10% 0px -80% 0px', threshold: 0 },
    );

    const ids = [
        ...props.leadingSections.map((section) => section.id),
        ...form.job_description.map((_, i) => sectionDomId(i)),
    ];

    for (const id of ids) {
        const el = document.getElementById(id);

        if (el) {
            observer.observe(el);
        }
    }
});

onBeforeUnmount(() => observer?.disconnect());
</script>

<template>
    <div
        class="lg:grid lg:grid-cols-[320px_minmax(0,1fr)] lg:items-start lg:gap-8"
    >
        <!-- Section navigator -->
        <nav
            class="sticky top-4 z-10 mb-4 max-h-[calc(100vh-2rem)] overflow-y-auto lg:mb-0"
        >
            <div v-if="$slots.action" class="mb-2 flex items-center">
                <slot name="action" />
            </div>

            <ul class="hidden flex-col gap-0.5 lg:flex">
                <!--
                    Page-supplied sections first: they are facts about the
                    person, read before the document that describes the role.
                -->
                <li v-for="section in leadingSections" :key="section.id">
                    <button
                        type="button"
                        :class="[
                            'w-full cursor-pointer truncate rounded-md px-3 py-1.5 text-left text-sm transition',
                            activeId === section.id
                                ? 'bg-muted font-medium text-foreground'
                                : 'text-muted-foreground hover:bg-muted/60 hover:text-foreground',
                        ]"
                        @click="scrollTo(section.id)"
                    >
                        {{ section.title }}
                    </button>
                </li>

                <li v-for="(section, i) in form.job_description" :key="i">
                    <button
                        type="button"
                        :class="[
                            'w-full cursor-pointer truncate rounded-md px-3 py-1.5 text-left text-sm transition',
                            activeId === sectionDomId(i)
                                ? 'bg-muted font-medium text-foreground'
                                : 'text-muted-foreground hover:bg-muted/60 hover:text-foreground',
                        ]"
                        @click="scrollTo(sectionDomId(i))"
                    >
                        {{ section.title }}
                    </button>
                </li>
            </ul>
        </nav>

        <div class="flex min-w-0 flex-col gap-6">
            <slot name="leading" />

            <section
                v-for="(section, i) in form.job_description"
                :id="sectionDomId(i)"
                :key="i"
                :data-index="i"
                class="scroll-mt-4 rounded-xl border bg-card p-5"
            >
                <div class="mb-3 flex items-center justify-between gap-2">
                    <h3 class="min-w-0 flex-1 truncate font-semibold">
                        {{ section.title }}
                    </h3>
                    <!-- The KPI section has no rich-text body to edit; it is
                         maintained on its own page. -->
                    <Link
                        v-if="isKpiSection(section) && kpisManageUrl"
                        :href="kpisManageUrl"
                        class="shrink-0 text-sm text-muted-foreground underline-offset-4 hover:text-foreground hover:underline"
                    >
                        Manage KPIs
                    </Link>
                    <SectionEditToggle
                        v-else-if="!isKpiSection(section)"
                        :active="isEditing(i)"
                        :can-edit="canEdit"
                        :processing="form.processing"
                        @edit="startEditing(i)"
                        @save="save"
                        @cancel="cancel"
                    />
                </div>

                <KpiList v-if="isKpiSection(section)" :kpis="kpis" />
                <RichTextEditor
                    v-else-if="isEditing(i)"
                    v-model="section.body"
                />
                <div
                    v-else-if="section.body"
                    class="rich-text max-w-none text-sm"
                    v-html="section.body"
                />
                <p v-else class="text-sm text-muted-foreground">
                    No content yet.
                </p>
            </section>
        </div>
    </div>
</template>
