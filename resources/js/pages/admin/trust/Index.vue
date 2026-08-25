<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    ArrowDown,
    ArrowUp,
    ExternalLink,
    Eye,
    EyeOff,
    Pencil,
    Plus,
    RotateCcw,
    ShieldCheck,
    Trash2,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import {
    restoreDefaults,
    update as updatePage,
} from '@/actions/App/Http/Controllers/Admin/TrustController';
import {
    destroy,
    reorder,
    store,
    toggle,
    update as updateSection,
} from '@/actions/App/Http/Controllers/Admin/TrustSectionController';
import EmptyState from '@/components/EmptyState.vue';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import RichTextEditor from '@/components/RichTextEditor.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useConfirm } from '@/composables/useConfirm';
import { trustIcon } from '@/lib/trust';
import { dashboard, security } from '@/routes';
import * as adminTrust from '@/routes/admin/trust';

type Section = {
    id: number;
    slug: string;
    icon: string;
    title: string;
    summary: string | null;
    items: string[];
    is_published: boolean;
    is_default: boolean;
    updated_at: string | null;
};

const props = defineProps<{
    page: {
        heading: string;
        heading_highlight: string | null;
        intro: string | null;
        updated_by: string | null;
        updated_at: string | null;
    };
    sections: Section[];
    iconOptions: { value: string; label: string }[];
}>();

const { confirm } = useConfirm();

const pageForm = useForm({
    heading: props.page.heading,
    heading_highlight: props.page.heading_highlight ?? '',
    intro: props.page.intro ?? '',
});

/** The section open in the dialog, or null while creating a new one. */
const editing = ref<Section | null>(null);
const dialogOpen = ref(false);

const sectionForm = useForm({
    title: '',
    icon: 'shield-check',
    summary: '',
    // One control per line: the way the points are written is the way they are
    // read on the page, so the editor is a plain list rather than a repeater.
    items: '',
    is_published: true,
});

const publishedCount = computed(
    () => props.sections.filter((section) => section.is_published).length,
);

const dialogTitle = computed(() =>
    editing.value ? 'Edit section' : 'New section',
);

function savePage(): void {
    pageForm.put(updatePage.url(), { preserveScroll: true });
}

function openCreate(): void {
    editing.value = null;
    sectionForm.reset();
    sectionForm.clearErrors();
    dialogOpen.value = true;
}

function openEdit(section: Section): void {
    editing.value = section;
    sectionForm.clearErrors();
    sectionForm.title = section.title;
    sectionForm.icon = section.icon;
    sectionForm.summary = section.summary ?? '';
    sectionForm.items = section.items.join('\n');
    sectionForm.is_published = section.is_published;
    dialogOpen.value = true;
}

function saveSection(): void {
    const section = editing.value;

    const options = {
        preserveScroll: true,
        onSuccess: () => {
            dialogOpen.value = false;
            sectionForm.reset();
        },
    };

    if (section) {
        sectionForm.put(updateSection.url(section.id), options);

        return;
    }

    sectionForm.post(store.url(), options);
}

/**
 * Move a section one place. The whole order is sent rather than the moved
 * section alone: a move changes the position of the one it passed too.
 */
function move(section: Section, direction: -1 | 1): void {
    const at = props.sections.findIndex(
        (candidate) => candidate.id === section.id,
    );
    const swapWith = props.sections[at + direction];

    if (!swapWith) {
        return;
    }

    const ids = props.sections.map((candidate) => {
        if (candidate.id === section.id) {
            return swapWith.id;
        }

        if (candidate.id === swapWith.id) {
            return section.id;
        }

        return candidate.id;
    });

    router.post(reorder.url(), { ids }, { preserveScroll: true });
}

async function removeSection(section: Section): Promise<void> {
    const ok = await confirm({
        title: 'Delete section?',
        message: `Delete "${section.title}"? It disappears from the public page immediately.`,
        confirmLabel: 'Delete',
    });

    if (ok) {
        router.delete(destroy.url(section.id), { preserveScroll: true });
    }
}

async function restore(): Promise<void> {
    const ok = await confirm({
        title: 'Restore default content?',
        message:
            'The heading, the introduction, and the sections CorePathBPO ships with are rewritten to their original wording. Sections you added yourself are left alone.',
        confirmLabel: 'Restore',
    });

    if (ok) {
        router.post(restoreDefaults.url(), {}, { preserveScroll: true });
    }
}

function toggleSection(section: Section): void {
    router.post(toggle.url(section.id), {}, { preserveScroll: true });
}

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Trust & Security', href: adminTrust.index() },
        ],
    },
});
</script>

<template>
    <Head title="Trust & Security" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Trust & Security"
            description="The public Security, Reliability & Compliance page — what U.S. buyers read when they run due diligence on us."
        >
            <template #actions>
                <a
                    :href="security.url()"
                    target="_blank"
                    rel="noopener"
                    class="inline-flex items-center gap-2 rounded-md border border-input px-3 py-2 text-sm font-medium transition hover:bg-accent"
                >
                    <ExternalLink class="h-4 w-4" />
                    View page
                </a>
                <Button type="button" variant="ghost" @click="restore">
                    <RotateCcw class="h-4 w-4" />
                    Restore defaults
                </Button>
                <Button type="button" @click="openCreate">
                    <Plus class="h-4 w-4" />
                    New Section
                </Button>
            </template>
        </PageHeader>

        <!-- The page's own heading and opening paragraph. -->
        <Card>
            <CardHeader>
                <CardTitle>Page introduction</CardTitle>
            </CardHeader>
            <CardContent>
                <form class="space-y-5" @submit.prevent="savePage">
                    <div>
                        <Label for="heading">Heading</Label>
                        <Input
                            id="heading"
                            v-model="pageForm.heading"
                            class="mt-2"
                        />
                        <InputError
                            class="mt-2"
                            :message="pageForm.errors.heading"
                        />
                    </div>

                    <div>
                        <Label for="heading-highlight">
                            Highlighted word
                        </Label>
                        <p class="mt-1 text-xs text-muted-foreground">
                            Printed in the brand green. Must appear in the
                            heading above, or nothing is coloured.
                        </p>
                        <Input
                            id="heading-highlight"
                            v-model="pageForm.heading_highlight"
                            class="mt-2"
                        />
                        <InputError
                            class="mt-2"
                            :message="pageForm.errors.heading_highlight"
                        />
                    </div>

                    <div>
                        <Label for="intro">Opening paragraph</Label>
                        <div class="mt-2">
                            <RichTextEditor
                                v-model="pageForm.intro"
                                placeholder="What a buyer is actually deciding when they give an offshore team access."
                                min-height="min-h-32"
                            />
                        </div>
                        <InputError
                            class="mt-2"
                            :message="pageForm.errors.intro"
                        />
                    </div>

                    <div
                        class="flex flex-wrap items-center justify-between gap-3"
                    >
                        <p class="text-xs text-muted-foreground">
                            <template v-if="page.updated_at">
                                Last edited {{ page.updated_at
                                }}<template v-if="page.updated_by">
                                    by {{ page.updated_by }}</template
                                >.
                            </template>
                        </p>
                        <Button type="submit" :disabled="pageForm.processing">
                            {{ pageForm.processing ? 'Saving...' : 'Save' }}
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>

        <h2 class="text-sm font-semibold">
            Sections
            <span class="font-normal text-muted-foreground">
                ({{ publishedCount }} of {{ sections.length }} on the public
                page)
            </span>
        </h2>

        <EmptyState
            v-if="sections.length === 0"
            :icon="ShieldCheck"
            title="No sections yet"
            description="Write the controls a prospective client asks about, or bring back the ones CorePathBPO ships with."
        >
            <div class="flex gap-2">
                <Button type="button" variant="outline" @click="restore">
                    <RotateCcw class="h-4 w-4" />
                    Restore defaults
                </Button>
                <Button type="button" @click="openCreate">
                    <Plus class="h-4 w-4" />
                    New Section
                </Button>
            </div>
        </EmptyState>

        <div v-else class="grid gap-4">
            <article
                v-for="(section, index) in sections"
                :key="section.id"
                class="rounded-xl border border-sidebar-border/70 bg-card p-5 shadow-sm dark:border-sidebar-border"
            >
                <div class="flex items-start gap-4">
                    <div
                        class="grid h-11 w-11 shrink-0 place-items-center rounded-lg bg-primary/10 text-primary"
                    >
                        <component
                            :is="trustIcon(section.icon)"
                            class="h-5 w-5"
                        />
                    </div>

                    <div class="min-w-0 flex-1">
                        <div
                            class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between"
                        >
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="font-semibold">
                                        {{ section.title }}
                                    </h3>
                                    <span
                                        :class="[
                                            'rounded-full px-2.5 py-1 text-xs font-medium',
                                            section.is_published
                                                ? 'bg-primary/10 text-primary'
                                                : 'bg-muted text-muted-foreground',
                                        ]"
                                    >
                                        {{
                                            section.is_published
                                                ? 'On the page'
                                                : 'Hidden'
                                        }}
                                    </span>
                                    <span
                                        v-if="section.is_default"
                                        class="rounded-full bg-muted px-2.5 py-1 text-xs font-medium text-muted-foreground"
                                        title="Restoring defaults rewrites this section"
                                    >
                                        Shipped
                                    </span>
                                </div>
                                <!-- eslint-disable-next-line vue/no-v-html -- sanitized through the HTMLPurifier "policy" profile on save -->
                                <div
                                    v-if="section.summary"
                                    class="rich-text mt-1.5 text-sm text-muted-foreground"
                                    v-html="section.summary"
                                ></div>
                            </div>
                            <p
                                v-if="section.updated_at"
                                class="text-xs whitespace-nowrap text-muted-foreground"
                            >
                                {{ section.updated_at }}
                            </p>
                        </div>

                        <ul class="mt-4 grid gap-1.5 sm:grid-cols-2">
                            <li
                                v-for="item in section.items"
                                :key="item"
                                class="text-sm leading-6 text-muted-foreground"
                            >
                                • {{ item }}
                            </li>
                        </ul>

                        <div class="mt-5 flex flex-wrap justify-end gap-2">
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                :disabled="index === 0"
                                aria-label="Move up"
                                @click="move(section, -1)"
                            >
                                <ArrowUp class="h-4 w-4" />
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                :disabled="index === sections.length - 1"
                                aria-label="Move down"
                                @click="move(section, 1)"
                            >
                                <ArrowDown class="h-4 w-4" />
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                @click="toggleSection(section)"
                            >
                                <component
                                    :is="section.is_published ? EyeOff : Eye"
                                    class="h-4 w-4"
                                />
                                {{ section.is_published ? 'Hide' : 'Show' }}
                            </Button>
                            <Button
                                type="button"
                                variant="secondary"
                                size="sm"
                                @click="openEdit(section)"
                            >
                                <Pencil class="h-4 w-4" />
                                Edit
                            </Button>
                            <Button
                                type="button"
                                variant="destructive"
                                size="sm"
                                @click="removeSection(section)"
                            >
                                <Trash2 class="h-4 w-4" />
                                Delete
                            </Button>
                        </div>
                    </div>
                </div>
            </article>
        </div>

        <Dialog :open="dialogOpen" @update:open="dialogOpen = $event">
            <DialogContent class="sm:max-w-2xl">
                <form class="space-y-5" @submit.prevent="saveSection">
                    <DialogHeader>
                        <DialogTitle>{{ dialogTitle }}</DialogTitle>
                        <DialogDescription>
                            A heading, a sentence of context, and the controls
                            listed beneath it.
                        </DialogDescription>
                    </DialogHeader>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <Label for="section-title">Title</Label>
                            <Input
                                id="section-title"
                                v-model="sectionForm.title"
                                class="mt-2"
                            />
                            <InputError
                                class="mt-2"
                                :message="sectionForm.errors.title"
                            />
                        </div>

                        <div>
                            <Label for="section-icon">Icon</Label>
                            <Select v-model="sectionForm.icon">
                                <SelectTrigger
                                    id="section-icon"
                                    class="mt-2 w-full"
                                >
                                    <SelectValue placeholder="Select icon" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="icon in iconOptions"
                                        :key="icon.value"
                                        :value="icon.value"
                                    >
                                        {{ icon.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError
                                class="mt-2"
                                :message="sectionForm.errors.icon"
                            />
                        </div>
                    </div>

                    <div>
                        <Label for="section-summary">Summary</Label>
                        <div class="mt-2">
                            <RichTextEditor
                                v-model="sectionForm.summary"
                                placeholder="A sentence of context for the controls beneath."
                                min-height="min-h-24"
                            />
                        </div>
                        <InputError
                            class="mt-2"
                            :message="sectionForm.errors.summary"
                        />
                    </div>

                    <div>
                        <Label for="section-items">Controls</Label>
                        <p class="mt-1 text-xs text-muted-foreground">
                            One per line. Each line becomes a ticked point on
                            the page.
                        </p>
                        <textarea
                            id="section-items"
                            v-model="sectionForm.items"
                            rows="9"
                            class="mt-2 w-full rounded-md border border-input bg-transparent px-3 py-2 font-mono text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        ></textarea>
                        <InputError
                            class="mt-2"
                            :message="sectionForm.errors.items"
                        />
                    </div>

                    <label class="flex items-center gap-3 text-sm">
                        <input
                            v-model="sectionForm.is_published"
                            type="checkbox"
                            class="size-4 rounded border-input"
                        />
                        Show this section on the public page
                    </label>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="dialogOpen = false"
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            :disabled="sectionForm.processing"
                        >
                            {{
                                sectionForm.processing
                                    ? 'Saving...'
                                    : editing
                                      ? 'Save changes'
                                      : 'Create'
                            }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
