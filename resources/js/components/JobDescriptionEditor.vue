<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import SectionEditToggle from '@/components/employee-201/SectionEditToggle.vue';
import RichTextEditor from '@/components/RichTextEditor.vue';

type Section = { title: string; body: string };

/** Fixed job-description sections, in order. */
const SECTION_TITLES = [
    'Overview',
    'Position Information',
    'Duties & Responsibilities',
    'Key Performance Indicators',
    'Minimum Qualifications',
] as const;

const props = defineProps<{
    modelValue: Section[];
    canEdit: boolean;
    /** PUT endpoint that persists the section list. */
    endpoint: string;
}>();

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
const activeIndex = ref(0);

const sectionDomId = (i: number) => `jd-section-${i}`;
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

function scrollTo(i: number): void {
    activeIndex.value = i;
    document
        .getElementById(sectionDomId(i))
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
                    const index = Number(
                        entry.target.getAttribute('data-index'),
                    );
                    if (!Number.isNaN(index)) {
                        activeIndex.value = index;
                    }
                }
            }
        },
        { rootMargin: '-10% 0px -80% 0px', threshold: 0 },
    );
    for (let i = 0; i < form.job_description.length; i++) {
        const el = document.getElementById(sectionDomId(i));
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
            <!--
                Title and action live in the nav, mirroring the information
                sheet: both documents sit behind the same tab strip, so the
                heading belongs in the same place in both.
            -->
            <div class="mb-2 flex items-center gap-1.5 px-3">
                <slot name="action" />
                <p
                    class="text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                >
                    Job Description
                </p>
            </div>
            <!--
                Above the section links, not below: these are facts you read,
                while the list beneath is navigation for the document itself.
            -->
            <div v-if="$slots.sidebar" class="mb-4 flex flex-col gap-4">
                <slot name="sidebar" />
            </div>

            <ul class="hidden flex-col gap-0.5 lg:flex">
                <li v-for="(section, i) in form.job_description" :key="i">
                    <button
                        type="button"
                        :class="[
                            'w-full cursor-pointer truncate rounded-md px-3 py-1.5 text-left text-sm transition',
                            activeIndex === i
                                ? 'bg-muted font-medium text-foreground'
                                : 'text-muted-foreground hover:bg-muted/60 hover:text-foreground',
                        ]"
                        @click="scrollTo(i)"
                    >
                        {{ section.title }}
                    </button>
                </li>
            </ul>
        </nav>

        <div class="flex min-w-0 flex-col gap-6">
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
                    <SectionEditToggle
                        :active="isEditing(i)"
                        :can-edit="canEdit"
                        :processing="form.processing"
                        @edit="startEditing(i)"
                        @save="save"
                        @cancel="cancel"
                    />
                </div>

                <RichTextEditor v-if="isEditing(i)" v-model="section.body" />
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
