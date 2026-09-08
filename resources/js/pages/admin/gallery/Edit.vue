<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ExternalLink,
    GripVertical,
    ImagePlus,
    Loader2,
    Trash2,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import { useConfirm } from '@/composables/useConfirm';
import { dashboard } from '@/routes';
import * as adminGallery from '@/routes/admin/gallery';
import * as galleryPhotos from '@/routes/admin/gallery/photos';

type Photo = {
    id: number;
    src: string;
    full: string;
    caption: string | null;
    ratio: number;
};

const props = defineProps<{
    album: {
        id: number;
        title: string;
        slug: string;
        category: string;
        category_label: string;
        public_url: string;
        description: string | null;
        event_date: string | null;
        is_published: boolean;
        photos: Photo[];
    };
    categories: { value: string; label: string }[];
    maxPerUpload: number;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Photo Albums', href: adminGallery.index() },
        ],
    },
});

const { confirm } = useConfirm();

/** Back to the tab this album lives on, not whichever one opens by default. */
const indexUrl = computed(() =>
    adminGallery.index.url({ query: { category: props.album.category } }),
);

// --- Album details ---
const details = useForm({
    title: props.album.title,
    category: props.album.category,
    description: props.album.description ?? '',
    event_date: props.album.event_date ?? '',
    is_published: props.album.is_published,
});

const saveDetails = (): void => {
    details.put(adminGallery.update(props.album.id).url, {
        preserveScroll: true,
    });
};

// --- Uploading ---
const fileInput = ref<HTMLInputElement | null>(null);
const uploading = ref(false);
const uploadError = ref<string | null>(null);

const upload = (files: FileList | null): void => {
    if (!files || files.length === 0) {
        return;
    }

    uploadError.value = null;

    if (files.length > props.maxPerUpload) {
        uploadError.value = `Up to ${props.maxPerUpload} photos at a time — you picked ${files.length}.`;

        return;
    }

    uploading.value = true;

    router.post(
        galleryPhotos.store(props.album.id).url,
        { images: Array.from(files) },
        {
            forceFormData: true,
            preserveScroll: true,
            onError: (errors) => {
                uploadError.value =
                    Object.values(errors)[0] ??
                    'Those photos could not be uploaded.';
            },
            onFinish: () => {
                uploading.value = false;

                if (fileInput.value) {
                    fileInput.value.value = '';
                }
            },
        },
    );
};

// --- Drag to reorder ---
// The first photo is the album cover, so the order is the one thing on this
// page that has a visible effect on the public site.
const dragIndex = ref<number | null>(null);
const overIndex = ref<number | null>(null);

const onDrop = (target: number): void => {
    const from = dragIndex.value;
    dragIndex.value = null;
    overIndex.value = null;

    if (from === null || from === target) {
        return;
    }

    const ids = props.album.photos.map((photo) => photo.id);
    const [moved] = ids.splice(from, 1);
    ids.splice(target, 0, moved);

    router.post(
        galleryPhotos.reorder(props.album.id).url,
        { ids },
        { preserveScroll: true },
    );
};

// --- Captions ---
const editingCaption = ref<number | null>(null);
const captionDraft = ref('');

const startCaption = (photo: Photo): void => {
    editingCaption.value = photo.id;
    captionDraft.value = photo.caption ?? '';
};

const saveCaption = (photo: Photo): void => {
    const caption = captionDraft.value;
    editingCaption.value = null;

    if (caption === (photo.caption ?? '')) {
        return;
    }

    router.put(
        galleryPhotos.update([props.album.id, photo.id]).url,
        { caption },
        { preserveScroll: true },
    );
};

const removePhoto = async (photo: Photo): Promise<void> => {
    const ok = await confirm({
        title: 'Remove this photo?',
        message: 'It is deleted from the album and from storage.',
        confirmLabel: 'Remove',
    });

    if (ok) {
        router.delete(galleryPhotos.destroy([props.album.id, photo.id]).url, {
            preserveScroll: true,
        });
    }
};

const removeAlbum = async (): Promise<void> => {
    const ok = await confirm({
        title: `Delete "${props.album.title}"?`,
        message: `This permanently deletes the album and all ${props.album.photos.length} of its photos.`,
        confirmLabel: 'Delete album',
    });

    if (ok) {
        router.delete(adminGallery.destroy(props.album.id).url);
    }
};

const canPublish = computed(() => props.album.photos.length > 0);
</script>

<template>
    <Head :title="album.title" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <Button as-child variant="ghost" size="icon">
                    <Link :href="indexUrl">
                        <ArrowLeft class="h-4 w-4" />
                    </Link>
                </Button>
                <div>
                    <h1 class="text-xl font-bold tracking-tight">
                        {{ album.title }}
                    </h1>
                    <p class="text-sm text-muted-foreground">
                        {{ album.photos.length }}
                        {{ album.photos.length === 1 ? 'photo' : 'photos' }}
                        <Badge
                            :variant="
                                album.is_published ? 'default' : 'secondary'
                            "
                            class="ml-1"
                        >
                            {{ album.is_published ? 'Published' : 'Draft' }}
                        </Badge>
                        <Badge variant="outline" class="ml-1">
                            {{ album.category_label }}
                        </Badge>
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                <Button as-child variant="outline">
                    <a :href="album.public_url" target="_blank" rel="noopener">
                        <ExternalLink class="h-4 w-4" />
                        Preview
                    </a>
                </Button>
                <Button variant="ghost" @click="removeAlbum">
                    <Trash2 class="h-4 w-4 text-destructive" />
                    Delete
                </Button>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-[20rem_1fr]">
            <!-- DETAILS -->
            <Card class="h-fit gap-0 p-5">
                <h2
                    class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                >
                    Album details
                </h2>

                <form class="mt-4 grid gap-4" @submit.prevent="saveDetails">
                    <div class="grid gap-1.5">
                        <Label for="title">Title</Label>
                        <Input id="title" v-model="details.title" />
                        <InputError :message="details.errors.title" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="category">Public page</Label>
                        <Select id="category" v-model="details.category">
                            <SelectTrigger>
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="option in categories"
                                    :key="option.value"
                                    :value="option.value"
                                >
                                    {{ option.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <p class="text-xs text-muted-foreground">
                            Which page this album is listed on. Changing it
                            moves the album's public URL with it.
                        </p>
                        <InputError :message="details.errors.category" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="event_date">Date of the event</Label>
                        <Input
                            id="event_date"
                            v-model="details.event_date"
                            type="date"
                        />
                        <InputError :message="details.errors.event_date" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="description">Description</Label>
                        <Textarea
                            id="description"
                            v-model="details.description"
                            rows="4"
                        />
                        <InputError :message="details.errors.description" />
                    </div>

                    <div
                        class="flex items-start justify-between gap-3 rounded-lg border p-3"
                    >
                        <div class="min-w-0">
                            <Label for="is_published" class="font-medium">
                                Published
                            </Label>
                            <p class="mt-0.5 text-xs text-muted-foreground">
                                <template v-if="canPublish">
                                    Visible on the public page.
                                </template>
                                <template v-else>
                                    Add at least one photo — an empty album
                                    stays hidden even when published.
                                </template>
                            </p>
                        </div>
                        <Switch
                            id="is_published"
                            v-model="details.is_published"
                            :disabled="!canPublish"
                        />
                    </div>

                    <Button type="submit" :disabled="details.processing">
                        {{ details.processing ? 'Saving…' : 'Save details' }}
                    </Button>
                </form>
            </Card>

            <!-- PHOTOS -->
            <Card class="gap-0 p-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2
                            class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                        >
                            Photos
                        </h2>
                        <p class="mt-1 text-xs text-muted-foreground">
                            Drag to reorder — the first photo is the album
                            cover. Click a caption to edit it.
                        </p>
                    </div>

                    <div>
                        <input
                            ref="fileInput"
                            type="file"
                            accept="image/png,image/jpeg,image/webp"
                            multiple
                            class="hidden"
                            @change="
                                upload(
                                    ($event.target as HTMLInputElement).files,
                                )
                            "
                        />
                        <Button
                            type="button"
                            :disabled="uploading"
                            @click="fileInput?.click()"
                        >
                            <Loader2
                                v-if="uploading"
                                class="h-4 w-4 animate-spin"
                            />
                            <ImagePlus v-else class="h-4 w-4" />
                            {{ uploading ? 'Uploading…' : 'Add photos' }}
                        </Button>
                    </div>
                </div>

                <p
                    v-if="uploadError"
                    class="mt-3 rounded-md bg-destructive/10 px-3 py-2 text-sm text-destructive"
                >
                    {{ uploadError }}
                </p>

                <div
                    v-if="album.photos.length === 0"
                    class="mt-6 rounded-lg border border-dashed py-16 text-center"
                >
                    <ImagePlus class="mx-auto h-6 w-6 text-muted-foreground" />
                    <p class="mt-3 text-sm font-medium">No photos yet</p>
                    <p class="mt-1 text-sm text-muted-foreground">
                        PNG, JPG, or WebP — up to {{ maxPerUpload }} at a time,
                        8MB each.
                    </p>
                </div>

                <div
                    v-else
                    class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"
                >
                    <div
                        v-for="(photo, index) in album.photos"
                        :key="photo.id"
                        class="group relative overflow-hidden rounded-xl border bg-muted transition"
                        :class="
                            overIndex === index
                                ? 'border-primary ring-2 ring-primary/30'
                                : 'border-border'
                        "
                        draggable="true"
                        @dragstart="dragIndex = index"
                        @dragover.prevent="overIndex = index"
                        @dragleave="overIndex = null"
                        @drop.prevent="onDrop(index)"
                        @dragend="
                            dragIndex = null;
                            overIndex = null;
                        "
                    >
                        <div
                            class="relative overflow-hidden"
                            style="aspect-ratio: 4 / 3"
                        >
                            <img
                                :src="photo.src"
                                :alt="photo.caption ?? ''"
                                class="absolute inset-0 h-full w-full object-cover"
                                loading="lazy"
                                decoding="async"
                            />

                            <Badge
                                v-if="index === 0"
                                class="absolute top-2 left-2"
                            >
                                Cover
                            </Badge>

                            <span
                                class="absolute top-2 right-2 cursor-grab rounded-md bg-background/80 p-1.5 opacity-0 backdrop-blur-sm transition group-hover:opacity-100"
                                aria-hidden="true"
                            >
                                <GripVertical
                                    class="h-4 w-4 text-muted-foreground"
                                />
                            </span>

                            <Button
                                type="button"
                                size="icon"
                                variant="secondary"
                                class="absolute right-2 bottom-2 opacity-0 transition group-hover:opacity-100"
                                aria-label="Remove photo"
                                @click="removePhoto(photo)"
                            >
                                <Trash2 class="h-4 w-4 text-destructive" />
                            </Button>
                        </div>

                        <div class="bg-card p-2">
                            <Input
                                v-if="editingCaption === photo.id"
                                v-model="captionDraft"
                                class="h-8 text-xs"
                                placeholder="Caption"
                                autofocus
                                @blur="saveCaption(photo)"
                                @keyup.enter="saveCaption(photo)"
                            />
                            <button
                                v-else
                                type="button"
                                class="w-full truncate text-left text-xs text-muted-foreground hover:text-foreground"
                                @click="startCaption(photo)"
                            >
                                {{ photo.caption || 'Add a caption…' }}
                            </button>
                        </div>
                    </div>
                </div>
            </Card>
        </div>
    </div>
</template>
