<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    Check,
    Eye,
    ExternalLink,
    Image,
    Link2,
    Pencil,
    Plus,
    Sparkles,
    Trash2,
    Upload,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import {
    destroy,
    store,
    update,
} from '@/actions/App/Http/Controllers/Admin/SpotlightController';
import EmptyState from '@/components/EmptyState.vue';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useConfirm } from '@/composables/useConfirm';
import { dashboard, spotlight as publicSpotlight } from '@/routes';
import * as adminSpotlights from '@/routes/admin/spotlights';

const { confirm } = useConfirm();

type Spotlight = {
    id: number;
    title: string;
    employee_id: number | null;
    employee_name: string | null;
    image: string;
    thumb: string;
    /** False for a video-only spotlight, whose image and thumb are YouTube's. */
    has_graphic: boolean;
    video_url: string | null;
    featured_on: string;
    featured_label: string;
    is_published: boolean;
    /** The spotlight's own public address. */
    url: string;
    /** The same address, absolute, for pasting elsewhere. */
    share_url: string;
    /** Outside visitors only; signed-in staff and bots are not counted. */
    stats: { views: number; views_30d: number; visitors: number };
};

type Option = { value: string; label: string };

defineProps<{
    spotlights: Spotlight[];
    employees: Option[];
}>();

/** The select cannot hold an empty value, so "nobody" has a name of its own. */
const NO_EMPLOYEE = 'none';

const today = (): string => {
    const now = new Date();
    const pad = (n: number) => String(n).padStart(2, '0');

    return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;
};

const dialogOpen = ref(false);
const editingId = ref<number | null>(null);
const existingImage = ref<string | null>(null);
const previewUrl = ref<string | null>(null);

const form = useForm({
    title: '',
    employee_id: NO_EMPLOYEE,
    image: null as File | null,
    video_url: '',
    featured_on: today(),
    is_published: true,
});

const previewSrc = computed(
    () => previewUrl.value ?? existingImage.value ?? null,
);

const resetPreview = () => {
    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
    }

    previewUrl.value = null;
};

const onFileChange = (event: Event) => {
    const file = (event.target as HTMLInputElement).files?.[0] ?? null;
    resetPreview();
    form.image = file;

    if (file) {
        previewUrl.value = URL.createObjectURL(file);
    }
};

const openCreate = () => {
    editingId.value = null;
    existingImage.value = null;
    resetPreview();
    form.reset();
    form.clearErrors();
    form.featured_on = today();
    dialogOpen.value = true;
};

const openEdit = (spotlight: Spotlight) => {
    editingId.value = spotlight.id;
    existingImage.value = spotlight.has_graphic ? spotlight.thumb : null;
    resetPreview();
    form.clearErrors();
    form.title = spotlight.title;
    form.employee_id =
        spotlight.employee_id === null
            ? NO_EMPLOYEE
            : String(spotlight.employee_id);
    form.image = null;
    form.video_url = spotlight.video_url ?? '';
    form.featured_on = spotlight.featured_on;
    form.is_published = spotlight.is_published;
    dialogOpen.value = true;
};

const closeDialog = () => {
    dialogOpen.value = false;
    resetPreview();
    existingImage.value = null;
    editingId.value = null;
    form.reset();
};

const submit = () => {
    const isEditing = editingId.value !== null;

    form.transform((data) => {
        const payload: Record<string, unknown> = {
            title: data.title,
            employee_id:
                data.employee_id === NO_EMPLOYEE
                    ? null
                    : Number(data.employee_id),
            // Always sent, so clearing the field removes the video.
            video_url: data.video_url,
            featured_on: data.featured_on,
            // FormData carries strings; '1'/'0' pass the boolean rule.
            is_published: data.is_published ? 1 : 0,
        };

        if (isEditing) {
            payload._method = 'PUT';
        }

        if (data.image) {
            payload.image = data.image;
        }

        return payload;
    }).post(isEditing ? update.url(editingId.value!) : store.url(), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: closeDialog,
    });
};

const copiedId = ref<number | null>(null);

const copyLink = async (spotlight: Spotlight) => {
    try {
        await navigator.clipboard.writeText(spotlight.share_url);
        copiedId.value = spotlight.id;
        setTimeout(() => {
            if (copiedId.value === spotlight.id) {
                copiedId.value = null;
            }
        }, 2000);
    } catch {
        // Clipboard refused; the link is still one click away under "Open".
    }
};

const remove = async (spotlight: Spotlight) => {
    const ok = await confirm({
        title: 'Delete spotlight?',
        message: `“${spotlight.title}” and its graphic will be removed from the public site.`,
        confirmLabel: 'Delete',
    });

    if (!ok) {
        return;
    }

    router.delete(destroy.url(spotlight.id), { preserveScroll: true });
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Employee Spotlight', href: adminSpotlights.index() },
        ],
    },
});
</script>

<template>
    <Head title="Employee Spotlight" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Employee Spotlight"
            description="Finished graphics featuring a colleague, shown on the public site under About → Employee Spotlight, newest feature date first."
        >
            <template #actions>
                <Button as-child variant="outline">
                    <a
                        :href="publicSpotlight.url()"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        <ExternalLink class="h-4 w-4" />
                        View page
                    </a>
                </Button>
                <Button type="button" variant="secondary" @click="openCreate">
                    <Plus class="h-4 w-4" />
                    New Spotlight
                </Button>
            </template>
        </PageHeader>

        <EmptyState
            v-if="spotlights.length === 0"
            :icon="Sparkles"
            title="No spotlights yet"
            description="Upload a graphic featuring a colleague to start the public Employee Spotlight page."
        >
            <Button type="button" @click="openCreate">
                <Plus class="h-4 w-4" />
                New Spotlight
            </Button>
        </EmptyState>

        <div v-else class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <article
                v-for="spotlight in spotlights"
                :key="spotlight.id"
                class="flex flex-col overflow-hidden rounded-xl border border-sidebar-border/70 bg-card shadow-sm dark:border-sidebar-border"
            >
                <a
                    :href="
                        spotlight.has_graphic
                            ? spotlight.image
                            : (spotlight.video_url ?? spotlight.image)
                    "
                    target="_blank"
                    rel="noopener noreferrer"
                    class="block bg-muted/40"
                >
                    <img
                        :src="spotlight.thumb"
                        :alt="spotlight.title"
                        class="h-56 w-full object-contain"
                        loading="lazy"
                    />
                </a>

                <div class="flex flex-1 flex-col p-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            :class="[
                                'rounded-full px-2.5 py-1 text-xs font-medium',
                                spotlight.is_published
                                    ? 'bg-primary/10 text-primary'
                                    : 'bg-muted text-muted-foreground',
                            ]"
                        >
                            {{ spotlight.is_published ? 'Published' : 'Draft' }}
                        </span>
                        <span class="text-xs text-muted-foreground">
                            {{ spotlight.featured_label }}
                        </span>
                    </div>
                    <h2 class="mt-2 font-semibold">{{ spotlight.title }}</h2>
                    <p class="text-xs text-muted-foreground">
                        {{ spotlight.employee_name ?? 'No employee linked' }}
                    </p>

                    <p
                        class="mt-3 flex items-center gap-1.5 text-xs text-muted-foreground"
                        title="Outside visitors only — signed-in staff and bots are not counted."
                    >
                        <Eye class="h-3.5 w-3.5" />
                        <span class="font-medium text-foreground">
                            {{ spotlight.stats.views.toLocaleString() }}
                        </span>
                        {{ spotlight.stats.views === 1 ? 'view' : 'views' }}
                        · {{ spotlight.stats.views_30d.toLocaleString() }} in 30
                        days ·
                        {{ spotlight.stats.visitors.toLocaleString() }}
                        {{
                            spotlight.stats.visitors === 1
                                ? 'visitor'
                                : 'visitors'
                        }}
                    </p>

                    <div class="mt-4 flex flex-wrap gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="openEdit(spotlight)"
                        >
                            <Pencil class="h-4 w-4" />
                            Edit
                        </Button>
                        <template v-if="spotlight.is_published">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                @click="copyLink(spotlight)"
                            >
                                <Check
                                    v-if="copiedId === spotlight.id"
                                    class="h-4 w-4"
                                />
                                <Link2 v-else class="h-4 w-4" />
                                {{
                                    copiedId === spotlight.id
                                        ? 'Copied'
                                        : 'Copy link'
                                }}
                            </Button>
                            <Button as-child variant="outline" size="sm">
                                <a
                                    :href="spotlight.url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    <ExternalLink class="h-4 w-4" />
                                    Open
                                </a>
                            </Button>
                        </template>
                        <Button
                            type="button"
                            variant="destructive"
                            size="sm"
                            @click="remove(spotlight)"
                        >
                            <Trash2 class="h-4 w-4" />
                            Delete
                        </Button>
                    </div>
                </div>
            </article>
        </div>

        <Dialog
            :open="dialogOpen"
            @update:open="
                (value) => (value ? (dialogOpen = true) : closeDialog())
            "
        >
            <DialogContent class="sm:max-w-xl">
                <form
                    class="space-y-5"
                    enctype="multipart/form-data"
                    @submit.prevent="submit"
                >
                    <DialogHeader>
                        <DialogTitle>
                            {{
                                editingId === null
                                    ? 'New Spotlight'
                                    : 'Edit Spotlight'
                            }}
                        </DialogTitle>
                        <DialogDescription>
                            Upload the finished graphic as a PNG, JPG or WEBP
                            (max 10 MB).
                        </DialogDescription>
                    </DialogHeader>

                    <div>
                        <label class="text-sm font-medium" for="title">
                            Title
                        </label>
                        <Input
                            id="title"
                            v-model="form.title"
                            class="mt-2"
                            placeholder="Meet Maria, our Lead Accountant"
                        />
                        <InputError class="mt-2" :message="form.errors.title" />
                    </div>

                    <div>
                        <label class="text-sm font-medium">
                            Employee
                            <span class="font-normal text-muted-foreground">
                                (optional)
                            </span>
                        </label>
                        <Select v-model="form.employee_id">
                            <SelectTrigger class="mt-2 w-full">
                                <SelectValue placeholder="Select…" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem :value="NO_EMPLOYEE">
                                    No employee linked
                                </SelectItem>
                                <SelectItem
                                    v-for="option in employees"
                                    :key="option.value"
                                    :value="option.value"
                                >
                                    {{ option.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <p class="mt-2 text-xs text-muted-foreground">
                            For your reference only — the public page shows the
                            graphic and title.
                        </p>
                        <InputError
                            class="mt-2"
                            :message="form.errors.employee_id"
                        />
                    </div>

                    <div>
                        <label class="text-sm font-medium" for="featured_on">
                            Feature date
                        </label>
                        <Input
                            id="featured_on"
                            v-model="form.featured_on"
                            type="date"
                            class="mt-2"
                        />
                        <p class="mt-2 text-xs text-muted-foreground">
                            The public page lists the newest date first.
                        </p>
                        <InputError
                            class="mt-2"
                            :message="form.errors.featured_on"
                        />
                    </div>

                    <div>
                        <label class="text-sm font-medium" for="image">
                            Graphic
                        </label>
                        <div
                            class="mt-2 flex flex-col gap-3 sm:flex-row sm:items-center"
                        >
                            <div
                                class="grid h-32 w-28 shrink-0 place-items-center overflow-hidden rounded-lg border border-dashed border-sidebar-border/70 bg-muted/40"
                            >
                                <img
                                    v-if="previewSrc"
                                    :src="previewSrc"
                                    alt="Graphic preview"
                                    class="h-full w-full object-contain"
                                />
                                <Image
                                    v-else
                                    class="h-6 w-6 text-muted-foreground"
                                />
                            </div>

                            <label
                                class="inline-flex cursor-pointer items-center gap-2 rounded-md border border-input bg-transparent px-3 py-2 text-sm font-medium shadow-xs hover:bg-accent hover:text-accent-foreground"
                            >
                                <Upload class="h-4 w-4" />
                                {{
                                    existingImage !== null && !form.image
                                        ? 'Replace file'
                                        : 'Choose file'
                                }}
                                <input
                                    id="image"
                                    type="file"
                                    accept="image/png,image/jpeg,image/webp"
                                    class="sr-only"
                                    @change="onFileChange"
                                />
                            </label>
                        </div>
                        <p class="mt-2 text-xs text-muted-foreground">
                            Optional when a YouTube video is added below; the
                            card then uses the video's thumbnail.
                        </p>
                        <InputError class="mt-2" :message="form.errors.image" />
                    </div>

                    <div>
                        <label class="text-sm font-medium" for="video_url">
                            YouTube video (optional)
                        </label>
                        <Input
                            id="video_url"
                            v-model="form.video_url"
                            type="url"
                            inputmode="url"
                            placeholder="https://youtu.be/…"
                            class="mt-2"
                        />
                        <p class="mt-2 text-xs text-muted-foreground">
                            The graphic stays the card on the public page;
                            opening it plays this video.
                        </p>
                        <InputError
                            class="mt-2"
                            :message="form.errors.video_url"
                        />
                    </div>

                    <label class="flex items-center gap-3 text-sm">
                        <input
                            v-model="form.is_published"
                            type="checkbox"
                            class="size-4 rounded border-input"
                        />
                        Published (shown on the public site)
                    </label>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="closeDialog"
                        >
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="form.processing">
                            {{
                                form.processing
                                    ? 'Saving...'
                                    : editingId === null
                                      ? 'Create'
                                      : 'Save'
                            }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
