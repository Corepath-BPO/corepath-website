<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import {
    BarChart3,
    CalendarClock,
    ExternalLink,
    Eye,
    ImagePlus,
    ClipboardCheck,
    Save,
    Settings2,
    Star,
    Tag,
    Target,
    Trash2,
    UserRound,
    X,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import {
    destroy,
    store,
    update,
} from '@/actions/App/Http/Controllers/Admin/PostController';
import { store as storeImage } from '@/actions/App/Http/Controllers/Admin/PostImageController';
import InputError from '@/components/InputError.vue';
import RichTextEditor from '@/components/RichTextEditor.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Separator } from '@/components/ui/separator';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import { useConfirm } from '@/composables/useConfirm';
import * as adminPostCategories from '@/routes/admin/post-categories';
import * as blog from '@/routes/blog';

export type PostFormData = {
    id: number;
    title: string;
    slug: string;
    excerpt: string | null;
    body: string;
    cover_path: string | null;
    cover_alt: string | null;
    status: string;
    status_label: string;
    is_live: boolean;
    published_at: string | null;
    is_featured: boolean;
    meta_title: string | null;
    meta_description: string | null;
    categories: number[];
    tags: string[];
    service_links: string[];
    case_study_slug: string | null;
    checklist_key: string | null;
    user_id: number | null;
    author_name: string | null;
    byline: string | null;
    views: number;
    created_at: string | null;
};

export type ServiceLinkOption = {
    route: string;
    label: string;
    blurb: string | null;
    url: string;
};

export type CaseStudyOption = {
    slug: string;
    headline: string;
    client: string | null;
    industry: string | null;
};

export type ChecklistOption = {
    key: string;
    title: string;
    summary: string;
    /** False until the PDF has been added to public/downloads. */
    available: boolean;
};

export type PostAnalytics = {
    views: number;
    views_30d: number;
    views_7d: number;
    visitors: number;
    top_referrers: { host: string; views: number }[];
};

const props = defineProps<{
    /** The post being edited, or null when writing a new one. */
    post?: PostFormData | null;
    /** Public traffic to this article. Absent while writing a new one. */
    analytics?: PostAnalytics | null;
    categories: { id: number; name: string }[];
    tagSuggestions: string[];
    authors: { id: number; name: string }[];
    /** Who to credit by default on a new post — the writer. */
    defaultAuthorId: number | null;
    /** Service and role pages this article may point a reader at. */
    serviceLinkOptions: ServiceLinkOption[];
    /** Published case studies. Empty until config/case-studies.php has one. */
    caseStudyOptions: CaseStudyOption[];
    checklistOptions: ChecklistOption[];
}>();

const { confirm } = useConfirm();

const isEdit = computed(() => props.post != null);

const form = useForm<{
    title: string;
    slug: string;
    excerpt: string;
    body: string;
    cover: File | null;
    cover_alt: string;
    remove_cover: boolean;
    status: string;
    published_at: string;
    is_featured: boolean;
    meta_title: string;
    meta_description: string;
    categories: number[];
    tags: string[];
    service_links: string[];
    case_study_slug: string;
    checklist_key: string;
    user_id: number | null;
    author_name: string;
}>({
    title: props.post?.title ?? '',
    slug: props.post?.slug ?? '',
    excerpt: props.post?.excerpt ?? '',
    body: props.post?.body ?? '',
    cover: null,
    cover_alt: props.post?.cover_alt ?? '',
    remove_cover: false,
    status: props.post?.status ?? 'draft',
    published_at: props.post?.published_at ?? '',
    is_featured: props.post?.is_featured ?? false,
    meta_title: props.post?.meta_title ?? '',
    meta_description: props.post?.meta_description ?? '',
    categories: [...(props.post?.categories ?? [])],
    tags: [...(props.post?.tags ?? [])],
    service_links: [...(props.post?.service_links ?? [])],
    case_study_slug: props.post?.case_study_slug ?? '',
    checklist_key: props.post?.checklist_key ?? '',
    user_id: props.post ? props.post.user_id : props.defaultAuthorId,
    author_name: props.post?.author_name ?? '',
});

/**
 * The most links an article may carry, matching the rule the request enforces.
 * A reader offered every page on the site picks none of them.
 */
const MAX_SERVICE_LINKS = 4;

/**
 * Stands in for "nothing chosen" in the two selects. The Select primitive
 * treats an empty string as no value at all and shows the placeholder instead
 * of a pickable row, so clearing a choice needs a real value to bind to.
 */
const CLEAR = '__none__';

const caseStudyChoice = computed({
    get: (): string => form.case_study_slug || CLEAR,
    set: (value: string): void => {
        form.case_study_slug = value === CLEAR ? '' : value;
    },
});

const checklistChoice = computed({
    get: (): string => form.checklist_key || CLEAR,
    set: (value: string): void => {
        form.checklist_key = value === CLEAR ? '' : value;
    },
});

const coverInput = ref<HTMLInputElement | null>(null);
const pickedCoverUrl = ref<string | null>(null);
const tagDraft = ref('');

/**
 * Which kind of byline this post carries: a user of this system (the select
 * holds their id), a name typed by hand, or nobody.
 *
 * A typed name wins over a linked user, so a post carrying one opens in guest
 * mode however it was first saved.
 */
const GUEST = 'guest';
const NONE = 'none';

const authorMode = ref<string>(
    form.author_name
        ? GUEST
        : form.user_id !== null
          ? String(form.user_id)
          : NONE,
);

watch(authorMode, (mode) => {
    if (mode === GUEST) {
        // The guest name is the byline now; keep the field, drop the link.
        form.user_id = null;

        return;
    }

    form.author_name = '';
    form.user_id = mode === NONE ? null : Number(mode);
});

/** What the byline will read as once saved. */
const bylinePreview = computed(() => {
    if (authorMode.value === GUEST) {
        return form.author_name.trim() || 'No author';
    }

    if (authorMode.value === NONE) {
        return 'No author';
    }

    return (
        props.authors.find((author) => author.id === form.user_id)?.name ??
        'No author'
    );
});

/** The cover to show: the file just picked, else the one already saved. */
const coverPreview = computed(() => {
    if (pickedCoverUrl.value) {
        return pickedCoverUrl.value;
    }

    return form.remove_cover ? null : (props.post?.cover_path ?? null);
});

/**
 * The URL this post will live at. Blank while writing a new post with no title
 * yet, because there is nothing to slugify.
 */
const permalink = computed(() => {
    const slug = form.slug.trim() || slugify(form.title);

    return slug ? blog.show.url(slug) : '';
});

/**
 * Where the article can actually be opened right now: its saved slug, not the
 * one in the field. Following an unsaved slug edit would 404.
 */
const savedPermalink = computed(() =>
    props.post ? blog.show.url(props.post.slug) : '',
);

const availableTagSuggestions = computed(() =>
    props.tagSuggestions.filter((tag) => !form.tags.includes(tag)),
);

const metaTitlePreview = computed(
    () => form.meta_title.trim() || form.title.trim(),
);

const metaDescriptionPreview = computed(
    () => form.meta_description.trim() || form.excerpt.trim(),
);

// A new post's slug follows the title until someone edits the slug by hand;
// after that it is theirs to control. Saved posts keep their slug so an
// existing URL never changes behind the author's back.
const slugTouched = ref(isEdit.value);

watch(
    () => form.title,
    (title) => {
        if (!slugTouched.value) {
            form.slug = slugify(title);
        }
    },
);

function slugify(value: string): string {
    return value
        .toLowerCase()
        .trim()
        .replace(/[^a-z0-9\s-]/g, '')
        .replace(/[\s-]+/g, '-')
        .replace(/^-+|-+$/g, '');
}

/**
 * Typing in the permalink takes it off the title, but does not reformat it yet.
 *
 * Slugifying on every keystroke makes the field impossible to type in: the
 * trailing hyphen of "my-post" is stripped the instant it is typed, so no
 * multi-word slug can ever be entered by hand.
 */
function onSlugInput(): void {
    slugTouched.value = true;
}

/**
 * Tidy the slug once the author leaves the field -- and, if they emptied it,
 * hand control back to the title rather than saving a post with no permalink.
 */
function onSlugBlur(): void {
    form.slug = slugify(form.slug);

    if (form.slug === '') {
        slugTouched.value = false;
        form.slug = slugify(form.title);
    }
}

function pickCover(): void {
    coverInput.value?.click();
}

function onCoverPicked(event: Event): void {
    const file = (event.target as HTMLInputElement).files?.[0] ?? null;

    if (!file) {
        return;
    }

    if (pickedCoverUrl.value) {
        URL.revokeObjectURL(pickedCoverUrl.value);
    }

    form.cover = file;
    form.remove_cover = false;
    pickedCoverUrl.value = URL.createObjectURL(file);
}

function clearCover(): void {
    if (pickedCoverUrl.value) {
        URL.revokeObjectURL(pickedCoverUrl.value);
        pickedCoverUrl.value = null;
    }

    form.cover = null;
    form.remove_cover = true;
}

function addTag(): void {
    const name = tagDraft.value.trim().replace(/,$/, '');

    if (name && !form.tags.includes(name)) {
        form.tags.push(name);
    }

    tagDraft.value = '';
}

function addSuggestedTag(name: string): void {
    if (!form.tags.includes(name)) {
        form.tags.push(name);
    }
}

function removeTag(name: string): void {
    form.tags = form.tags.filter((tag) => tag !== name);
}

function toggleCategory(id: number, checked: boolean): void {
    form.categories = checked
        ? [...form.categories, id]
        : form.categories.filter((categoryId) => categoryId !== id);
}

/**
 * Ticking a service page appends it, so the order the editor picks them in is
 * the order the reader sees them in — the first link is the one the article
 * most wants clicked.
 */
function toggleServiceLink(route: string, checked: boolean): void {
    if (!checked) {
        form.service_links = form.service_links.filter(
            (name) => name !== route,
        );

        return;
    }

    if (form.service_links.length >= MAX_SERVICE_LINKS) {
        return;
    }

    form.service_links = [...form.service_links, route];
}

/**
 * Save, optionally forcing a status first -- that is what the "Save draft" and
 * "Publish" buttons do without making the author touch the status select.
 */
function submit(status?: string): void {
    if (status) {
        form.status = status;
    }

    if (props.post) {
        // Method spoofing so the cover upload posts as multipart.
        form.transform((data) => ({ ...data, _method: 'put' }));
        form.post(update.url(props.post.id), {
            preserveScroll: true,
            forceFormData: true,
            onSuccess: afterSave,
        });

        return;
    }

    form.transform((data) => data);
    form.post(store.url(), { forceFormData: true, onSuccess: afterSave });
}

function afterSave(): void {
    if (pickedCoverUrl.value) {
        URL.revokeObjectURL(pickedCoverUrl.value);
        pickedCoverUrl.value = null;
    }

    form.cover = null;
    form.remove_cover = false;
}

async function remove(): Promise<void> {
    if (!props.post) {
        return;
    }

    const ok = await confirm({
        title: 'Delete post?',
        message: `Delete "${props.post.title}"? This cannot be undone.`,
        confirmLabel: 'Delete',
    });

    if (ok) {
        router.delete(destroy.url(props.post.id));
    }
}
</script>

<template>
    <form
        class="grid gap-6 lg:grid-cols-3 lg:items-start"
        @submit.prevent="submit()"
    >
        <!-- WRITING COLUMN -->
        <div class="space-y-6 lg:col-span-2">
            <Card>
                <CardContent class="space-y-4 pt-6">
                    <div class="space-y-2">
                        <Label for="title" class="sr-only">Title</Label>
                        <Input
                            id="title"
                            v-model="form.title"
                            placeholder="Add a title"
                            class="h-auto border-0 px-0 text-2xl font-bold shadow-none focus-visible:ring-0 md:text-3xl"
                        />
                        <InputError :message="form.errors.title" />
                    </div>

                    <Separator />

                    <div class="space-y-2">
                        <Label
                            for="slug"
                            class="text-xs tracking-wide text-muted-foreground uppercase"
                        >
                            Permalink
                        </Label>
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="text-sm text-muted-foreground"
                                aria-hidden="true"
                            >
                                /blog/
                            </span>
                            <Input
                                id="slug"
                                v-model="form.slug"
                                placeholder="url-friendly-title"
                                class="h-8 max-w-sm flex-1 font-mono text-sm"
                                @input="onSlugInput"
                                @blur="onSlugBlur"
                            />
                            <Button
                                v-if="post"
                                type="button"
                                variant="ghost"
                                size="sm"
                                as-child
                            >
                                <a
                                    :href="savedPermalink"
                                    target="_blank"
                                    rel="noopener"
                                >
                                    <ExternalLink class="h-3.5 w-3.5" />
                                    {{ post.is_live ? 'View' : 'Preview' }}
                                </a>
                            </Button>
                        </div>
                        <p class="text-xs text-muted-foreground">
                            <template v-if="!slugTouched">
                                Follows the title. Edit it to set your own —
                                after that it stays put.
                            </template>
                            <template v-else-if="isEdit">
                                Changing this changes the article's public URL.
                                Any existing link to it will break.
                            </template>
                            <template v-else>
                                Clear the field to go back to following the
                                title.
                            </template>
                        </p>
                        <InputError :message="form.errors.slug" />
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardContent class="space-y-2 pt-6">
                    <RichTextEditor
                        v-model="form.body"
                        :upload-url="storeImage.url()"
                        placeholder="Write your article. Drag an image in, or use the image button."
                        min-height="min-h-[28rem]"
                        show-count
                    />
                    <InputError :message="form.errors.body" />
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle class="text-base">Excerpt</CardTitle>
                </CardHeader>
                <CardContent class="space-y-2">
                    <Textarea
                        v-model="form.excerpt"
                        rows="3"
                        maxlength="500"
                        placeholder="A short teaser shown on the blog index and in search results. Left blank, the opening of the article is used."
                    />
                    <p class="text-xs text-muted-foreground">
                        {{ form.excerpt.length }} / 500
                    </p>
                    <InputError :message="form.errors.excerpt" />
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2 text-base">
                        <Settings2 class="h-4 w-4" />
                        Search engine listing
                    </CardTitle>
                </CardHeader>
                <CardContent class="space-y-4">
                    <div
                        class="rounded-lg border bg-muted/40 p-4"
                        aria-label="Search result preview"
                    >
                        <p class="truncate text-xs text-muted-foreground">
                            corepathbpo.com{{ permalink }}
                        </p>
                        <p
                            class="mt-1 truncate text-base font-medium text-primary"
                        >
                            {{ metaTitlePreview || 'Untitled post' }}
                        </p>
                        <p
                            class="mt-1 line-clamp-2 text-sm text-muted-foreground"
                        >
                            {{
                                metaDescriptionPreview ||
                                'No description yet — write an excerpt or a meta description.'
                            }}
                        </p>
                    </div>

                    <div class="space-y-2">
                        <Label for="meta_title">Meta title</Label>
                        <Input
                            id="meta_title"
                            v-model="form.meta_title"
                            maxlength="255"
                            :placeholder="form.title || 'Defaults to the title'"
                        />
                        <InputError :message="form.errors.meta_title" />
                    </div>

                    <div class="space-y-2">
                        <Label for="meta_description">Meta description</Label>
                        <Textarea
                            id="meta_description"
                            v-model="form.meta_description"
                            rows="2"
                            maxlength="500"
                            placeholder="Defaults to the excerpt."
                        />
                        <InputError :message="form.errors.meta_description" />
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- SETTINGS COLUMN -->
        <div class="space-y-6 lg:sticky lg:top-4">
            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2 text-base">
                        <CalendarClock class="h-4 w-4" />
                        Publish
                    </CardTitle>
                </CardHeader>
                <CardContent class="space-y-4">
                    <div class="space-y-2">
                        <Label for="status">Status</Label>
                        <Select id="status" v-model="form.status">
                            <SelectTrigger class="w-full">
                                <SelectValue placeholder="Select a status" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="draft">Draft</SelectItem>
                                <SelectItem value="published">
                                    Published
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="form.errors.status" />
                    </div>

                    <div class="space-y-2">
                        <Label for="published_at">Publish date</Label>
                        <Input
                            id="published_at"
                            v-model="form.published_at"
                            type="datetime-local"
                        />
                        <p class="text-xs text-muted-foreground">
                            Leave empty to publish immediately. A future date
                            schedules the post — it stays hidden until then.
                        </p>
                        <InputError :message="form.errors.published_at" />
                    </div>

                    <div
                        class="flex items-start justify-between gap-4 rounded-lg border p-3"
                    >
                        <div class="space-y-0.5">
                            <Label
                                for="is_featured"
                                class="flex items-center gap-1.5"
                            >
                                <Star class="h-3.5 w-3.5" />
                                Featured
                            </Label>
                            <p class="text-xs text-muted-foreground">
                                Pin to the top of the blog.
                            </p>
                        </div>
                        <Switch id="is_featured" v-model="form.is_featured" />
                    </div>

                    <div
                        v-if="post"
                        class="space-y-1 text-xs text-muted-foreground"
                    >
                        <p>Status: {{ post.status_label }}</p>
                        <p class="flex items-center gap-1">
                            <Eye class="h-3 w-3" />
                            {{ post.views }} views
                        </p>
                    </div>

                    <Separator />

                    <div class="flex flex-wrap gap-2">
                        <Button
                            type="submit"
                            :disabled="form.processing"
                            class="flex-1"
                        >
                            <Save class="h-4 w-4" />
                            {{ isEdit ? 'Save changes' : 'Save post' }}
                        </Button>
                        <Button
                            v-if="form.status === 'draft'"
                            type="button"
                            variant="secondary"
                            :disabled="form.processing"
                            @click="submit('published')"
                        >
                            Publish
                        </Button>
                    </div>

                    <Button
                        v-if="post"
                        type="button"
                        variant="ghost"
                        class="w-full text-destructive hover:text-destructive"
                        @click="remove"
                    >
                        <Trash2 class="h-4 w-4" />
                        Delete post
                    </Button>
                </CardContent>
            </Card>

            <Card v-if="post && analytics">
                <CardHeader>
                    <CardTitle class="flex items-center gap-2 text-base">
                        <BarChart3 class="h-4 w-4" />
                        Traffic
                    </CardTitle>
                </CardHeader>
                <CardContent class="space-y-3">
                    <div class="grid grid-cols-2 gap-3">
                        <div class="rounded-lg border p-3">
                            <p class="text-2xl font-bold">
                                {{ analytics.views }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                Page views
                            </p>
                        </div>
                        <div class="rounded-lg border p-3">
                            <p class="text-2xl font-bold">
                                {{ analytics.visitors }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                Unique visitors
                            </p>
                        </div>
                        <div class="rounded-lg border p-3">
                            <p class="text-2xl font-bold">
                                {{ analytics.views_30d }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                Last 30 days
                            </p>
                        </div>
                        <div class="rounded-lg border p-3">
                            <p class="text-2xl font-bold">
                                {{ analytics.views_7d }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                Last 7 days
                            </p>
                        </div>
                    </div>

                    <div
                        v-if="analytics.top_referrers.length"
                        class="space-y-1.5"
                    >
                        <p class="text-xs font-medium text-muted-foreground">
                            Top referrers
                        </p>
                        <div
                            v-for="referrer in analytics.top_referrers"
                            :key="referrer.host"
                            class="flex items-center justify-between text-xs"
                        >
                            <span class="truncate">{{ referrer.host }}</span>
                            <span class="text-muted-foreground">
                                {{ referrer.views }}
                            </span>
                        </div>
                    </div>

                    <p class="text-xs text-muted-foreground">
                        Public visits only — your own views are not counted.
                    </p>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2 text-base">
                        <UserRound class="h-4 w-4" />
                        Author
                    </CardTitle>
                </CardHeader>
                <CardContent class="space-y-3">
                    <Select v-model="authorMode">
                        <SelectTrigger class="w-full">
                            <SelectValue placeholder="Select an author" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="author in authors"
                                :key="author.id"
                                :value="String(author.id)"
                            >
                                {{ author.name }}
                            </SelectItem>
                            <SelectItem :value="GUEST">
                                Guest author…
                            </SelectItem>
                            <SelectItem :value="NONE">No author</SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.user_id" />

                    <div v-if="authorMode === GUEST" class="space-y-2">
                        <Label for="author_name" class="text-xs">
                            Guest author name
                        </Label>
                        <Input
                            id="author_name"
                            v-model="form.author_name"
                            maxlength="100"
                            placeholder="e.g. Jane Dela Cruz"
                        />
                        <InputError :message="form.errors.author_name" />
                    </div>

                    <p class="text-xs text-muted-foreground">
                        Byline:
                        <span class="font-medium text-foreground">
                            {{ bylinePreview }}
                        </span>
                        <template v-if="bylinePreview === 'No author'">
                            — the article is credited to CorePathBPO.
                        </template>
                    </p>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2 text-base">
                        <ImagePlus class="h-4 w-4" />
                        Cover image
                    </CardTitle>
                </CardHeader>
                <CardContent class="space-y-3">
                    <div
                        v-if="coverPreview"
                        class="overflow-hidden rounded-lg border"
                    >
                        <img
                            :src="coverPreview"
                            alt="Cover preview"
                            class="aspect-video w-full object-cover"
                        />
                    </div>
                    <div
                        v-else
                        class="grid aspect-video place-items-center rounded-lg border border-dashed text-xs text-muted-foreground"
                    >
                        No cover image
                    </div>

                    <div class="flex gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            class="flex-1"
                            @click="pickCover"
                        >
                            {{ coverPreview ? 'Replace' : 'Upload' }}
                        </Button>
                        <Button
                            v-if="coverPreview"
                            type="button"
                            variant="ghost"
                            size="sm"
                            @click="clearCover"
                        >
                            <X class="h-4 w-4" />
                        </Button>
                    </div>
                    <input
                        ref="coverInput"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        class="hidden"
                        @change="onCoverPicked"
                    />
                    <InputError :message="form.errors.cover" />

                    <div class="space-y-2">
                        <Label for="cover_alt" class="text-xs">
                            Alt text
                        </Label>
                        <Input
                            id="cover_alt"
                            v-model="form.cover_alt"
                            class="h-8 text-sm"
                            placeholder="Describes the image for screen readers"
                        />
                        <InputError :message="form.errors.cover_alt" />
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle class="text-base">Categories</CardTitle>
                </CardHeader>
                <CardContent class="space-y-3">
                    <p
                        v-if="categories.length === 0"
                        class="text-sm text-muted-foreground"
                    >
                        No categories yet.
                    </p>
                    <div
                        v-for="category in categories"
                        :key="category.id"
                        class="flex items-center gap-2"
                    >
                        <Checkbox
                            :id="`category-${category.id}`"
                            :model-value="form.categories.includes(category.id)"
                            @update:model-value="
                                toggleCategory(category.id, $event === true)
                            "
                        />
                        <Label
                            :for="`category-${category.id}`"
                            class="text-sm font-normal"
                        >
                            {{ category.name }}
                        </Label>
                    </div>
                    <Button type="button" variant="ghost" size="sm" as-child>
                        <Link :href="adminPostCategories.index()">
                            Manage categories
                        </Link>
                    </Button>
                    <InputError :message="form.errors.categories" />
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2 text-base">
                        <Tag class="h-4 w-4" />
                        Tags
                    </CardTitle>
                </CardHeader>
                <CardContent class="space-y-3">
                    <Input
                        v-model="tagDraft"
                        placeholder="Type a tag, press Enter"
                        @keydown.enter.prevent="addTag"
                        @keydown.,.prevent="addTag"
                        @blur="addTag"
                    />
                    <div v-if="form.tags.length" class="flex flex-wrap gap-1.5">
                        <Badge
                            v-for="tag in form.tags"
                            :key="tag"
                            variant="secondary"
                            class="gap-1"
                        >
                            {{ tag }}
                            <button
                                type="button"
                                :aria-label="`Remove ${tag}`"
                                @click="removeTag(tag)"
                            >
                                <X class="h-3 w-3" />
                            </button>
                        </Badge>
                    </div>
                    <div
                        v-if="availableTagSuggestions.length"
                        class="space-y-1.5"
                    >
                        <p class="text-xs text-muted-foreground">Used before</p>
                        <div class="flex flex-wrap gap-1.5">
                            <Badge
                                v-for="tag in availableTagSuggestions.slice(
                                    0,
                                    12,
                                )"
                                :key="tag"
                                variant="outline"
                                class="cursor-pointer"
                                @click="addSuggestedTag(tag)"
                            >
                                {{ tag }}
                            </Badge>
                        </div>
                    </div>
                    <InputError :message="form.errors.tags" />
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2 text-base">
                        <Target class="h-4 w-4" />
                        Where this article sends readers
                    </CardTitle>
                </CardHeader>
                <CardContent class="space-y-5">
                    <div class="space-y-3">
                        <div class="flex items-baseline justify-between gap-2">
                            <Label class="text-xs">Service pages</Label>
                            <span class="text-xs text-muted-foreground">
                                {{ form.service_links.length }} /
                                {{ MAX_SERVICE_LINKS }}
                            </span>
                        </div>
                        <p class="text-xs text-muted-foreground">
                            Shown under the article, in the order you tick them.
                        </p>
                        <div
                            v-for="option in serviceLinkOptions"
                            :key="option.route"
                            class="flex items-start gap-2"
                        >
                            <Checkbox
                                :id="`service-${option.route}`"
                                class="mt-0.5"
                                :model-value="
                                    form.service_links.includes(option.route)
                                "
                                :disabled="
                                    !form.service_links.includes(
                                        option.route,
                                    ) &&
                                    form.service_links.length >=
                                        MAX_SERVICE_LINKS
                                "
                                @update:model-value="
                                    toggleServiceLink(
                                        option.route,
                                        $event === true,
                                    )
                                "
                            />
                            <Label
                                :for="`service-${option.route}`"
                                class="text-sm leading-5 font-normal"
                            >
                                {{ option.label }}
                            </Label>
                        </div>
                        <InputError :message="form.errors.service_links" />
                    </div>

                    <Separator />

                    <div class="space-y-2">
                        <Label class="text-xs">Case study</Label>
                        <Select v-model="caseStudyChoice">
                            <SelectTrigger class="w-full">
                                <SelectValue placeholder="No case study" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem :value="CLEAR">
                                    No case study
                                </SelectItem>
                                <SelectItem
                                    v-for="study in caseStudyOptions"
                                    :key="study.slug"
                                    :value="study.slug"
                                >
                                    {{ study.headline }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <p
                            v-if="caseStudyOptions.length === 0"
                            class="text-xs text-muted-foreground"
                        >
                            None published yet — add one to
                            config/case-studies.php.
                        </p>
                        <InputError :message="form.errors.case_study_slug" />
                    </div>

                    <Separator />

                    <div class="space-y-2">
                        <Label class="flex items-center gap-2 text-xs">
                            <ClipboardCheck class="h-3.5 w-3.5" />
                            Checklist offer
                        </Label>
                        <Select v-model="checklistChoice">
                            <SelectTrigger class="w-full">
                                <SelectValue placeholder="No checklist" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem :value="CLEAR">
                                    No checklist
                                </SelectItem>
                                <SelectItem
                                    v-for="checklist in checklistOptions"
                                    :key="checklist.key"
                                    :value="checklist.key"
                                >
                                    {{ checklist.title }}
                                    <template v-if="!checklist.available">
                                        (file not uploaded)
                                    </template>
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <p class="text-xs text-muted-foreground">
                            Replaces the mid-article prompt with a form. Every
                            request lands in the consultations queue.
                        </p>
                        <InputError :message="form.errors.checklist_key" />
                    </div>
                </CardContent>
            </Card>
        </div>
    </form>
</template>
